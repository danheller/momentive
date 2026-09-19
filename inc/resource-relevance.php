<?php
/**
 * AI-assisted Solution relevance tagging for resources.
 *
 * Problem this solves: the legacy site's "Featured Resources" admin screen
 * required a human to hand-pick posts per top-level solution CATEGORY
 * (~11 of them). That's too coarse for child solution pages — e.g. a
 * Ticketing page inherited whatever was picked for Fundraising broadly, so
 * "featured" content was often only tangentially related to the actual page
 * it appeared on. Re-doing that by hand at the CHILD solution level (~87 of
 * them) would be a worse editorial burden, not a better one — exactly the
 * kind of classification task worth delegating to an LLM instead.
 *
 * How it works:
 *   1. On publish/update of any resource post type (momentive_get_resource_
 *      post_types(), from inc/resources.php), a WP-Cron event is scheduled a
 *      short time later (so the editor's save isn't blocked on an API call).
 *   2. The cron callback sends the post's title/excerpt/content, plus the
 *      full list of child Solutions (name + short description), to Claude,
 *      and asks for the subset that's genuinely relevant.
 *   3. The result is written to the ordinary `relevant_solutions` ACF field
 *      (post_object, multiple — see acf-json/group_6a95a10cf001.json), so
 *      it's a normal, visible, editable field, not a hidden black box.
 *   4. momentive_query_resources_for_solution() (inc/resources.php) reads
 *      this field first, falling back to the pre-existing category-level
 *      mechanism only to top up remaining slots.
 *
 * Re-tagging is gated so it doesn't re-spend an API call on every save:
 * skipped when the post's content hasn't changed since the last successful
 * tag (tracked via a content hash in postmeta), and skipped entirely once an
 * editor has manually touched the field (tracked via
 * _momentive_relevance_manual_override) — an explicit AI re-tag is always
 * available via the "Re-tag Solution relevance (AI)" bulk action, which
 * clears that override flag.
 *
 * Requires one of:
 *   - a MOMENTIVE_ANTHROPIC_API_KEY constant defined in wp-config.php, or
 *   - a `momentive_anthropic_api_key` filter returning the key from
 *     wherever it's actually managed (env var, secrets plugin, etc.)
 * If neither is present, tagging silently no-ops (logged once per attempt)
 * rather than breaking saves.
 */

/* -----------------------------------------------------------------------
 * Scheduling
 * ---------------------------------------------------------------------*/

add_action( 'save_post', function ( int $post_id, WP_Post $post, bool $update ): void {
	if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( 'publish' !== $post->post_status ) {
		return;
	}
	if ( ! in_array( $post->post_type, momentive_get_resource_post_types(), true ) ) {
		return;
	}

	momentive_maybe_schedule_relevance_tagging( $post_id );
}, 20, 3 );

/**
 * Queue (or skip) an AI relevance-tagging pass for a resource post.
 *
 * @param int  $post_id Resource post ID.
 * @param bool $force   Bypass the unchanged-content check and any manual
 *                       override flag — used by the bulk "Re-tag" action.
 */
function momentive_maybe_schedule_relevance_tagging( int $post_id, bool $force = false ): void {
	$post = get_post( $post_id );
	if ( ! $post ) {
		return;
	}

	if ( $force ) {
		delete_post_meta( $post_id, '_momentive_relevance_manual_override' );
	} elseif ( get_post_meta( $post_id, '_momentive_relevance_manual_override', true ) ) {
		return; // an editor deliberately set this — don't auto-overwrite it
	} else {
		$hash          = momentive_resource_content_hash( $post );
		$existing_hash = get_post_meta( $post_id, '_momentive_relevance_hash', true );
		if ( '' !== $existing_hash && $existing_hash === $hash ) {
			return; // content unchanged since the last successful tag
		}
	}

	if ( wp_next_scheduled( 'momentive_tag_resource_relevance', [ $post_id ] ) ) {
		return; // already queued
	}

	// Deferred rather than run inline: keeps a slow/failed API call from
	// ever blocking or erroring an editor's save.
	wp_schedule_single_event( time() + 30, 'momentive_tag_resource_relevance', [ $post_id ] );
}

function momentive_resource_content_hash( WP_Post $post ): string {
	return md5( $post->post_title . '|' . $post->post_excerpt . '|' . $post->post_content );
}

add_action( 'momentive_tag_resource_relevance', 'momentive_tag_resource_relevance_now' );

function momentive_tag_resource_relevance_now( int $post_id ): void {
	$post = get_post( $post_id );
	if ( ! $post || 'publish' !== $post->post_status ) {
		return;
	}

	$candidates = momentive_get_taggable_child_solutions();
	if ( empty( $candidates ) ) {
		return;
	}

	$matched_ids = momentive_ask_llm_for_relevant_solutions( $post, $candidates );
	if ( null === $matched_ids ) {
		return; // API call failed or was unconfigured — leave hash alone so the next save retries
	}

	// Guard our own write so it isn't mistaken for a manual override (see
	// the acf/update_value listener below).
	$GLOBALS['momentive_relevance_autotagging'] = true;
	update_field( 'relevant_solutions', $matched_ids, $post_id );
	$GLOBALS['momentive_relevance_autotagging'] = false;

	update_post_meta( $post_id, '_momentive_relevance_hash', momentive_resource_content_hash( $post ) );
	update_post_meta( $post_id, '_momentive_relevance_tagged_at', time() );
}

/**
 * Once an editor changes `relevant_solutions` by hand (via the post edit
 * screen), stop auto-retagging that post until someone explicitly asks for
 * a re-tag (the bulk action below). Guarded against our own cron-driven
 * update_field() call via the $GLOBALS flag set in
 * momentive_tag_resource_relevance_now().
 */
add_filter( 'acf/update_value/name=relevant_solutions', function ( $value, $post_id, $field ) {
	if ( empty( $GLOBALS['momentive_relevance_autotagging'] ) ) {
		update_post_meta( $post_id, '_momentive_relevance_manual_override', 1 );
	}
	return $value;
}, 10, 3 );

/* -----------------------------------------------------------------------
 * Candidate list: every child Solution (top-level hub pages are excluded —
 * they're not the granularity this is trying to solve for).
 * ---------------------------------------------------------------------*/

/**
 * @return array<int,array{id:int,family:string,name:string,description:string}>
 */
function momentive_get_taggable_child_solutions(): array {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}

	$post_ids = get_posts( [
		'post_type'      => 'solutions',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'fields'         => 'ids',
	] );

	$cache = [];
	foreach ( $post_ids as $post_id ) {
		$parent_id = wp_get_post_parent_id( $post_id );
		if ( ! $parent_id ) {
			continue; // top-level hub page, not a taggable target
		}

		$description = get_the_excerpt( $post_id );
		if ( ! $description ) {
			$description = wp_trim_words( wp_strip_all_tags( get_post_field( 'post_content', $post_id ) ), 30 );
		}

		$cache[] = [
			'id'          => $post_id,
			'family'      => get_the_title( $parent_id ), // e.g. "Accounting Software" — gives the model context a child's name alone doesn't
			'name'        => get_the_title( $post_id ),
			'description' => $description,
		];
	}

	return $cache;
}

/**
 * Maximum number of solutions any single resource post may be tagged with.
 * Overridable without a code change:
 *   define( 'MOMENTIVE_RELEVANCE_MAX_TAGS', 3 );
 * or via filter:
 *   add_filter( 'momentive_relevance_max_tags', fn() => 3 );
 */
function momentive_relevance_max_tags(): int {
	$default = defined( 'MOMENTIVE_RELEVANCE_MAX_TAGS' ) ? (int) MOMENTIVE_RELEVANCE_MAX_TAGS : 4;
	return max( 1, (int) apply_filters( 'momentive_relevance_max_tags', $default ) );
}

/**
 * Resolve which solution family (hub post title) the given resource post
 * belongs to, based on its category terms. Returns an empty string when the
 * post has no categorized-to-a-solution category, or when multiple distinct
 * families are linked (ambiguous — better not to hint in that case).
 */
function momentive_resource_solution_family( WP_Post $post ): string {
	$term_ids = wp_get_post_terms( $post->ID, 'category', [ 'fields' => 'ids' ] );
	if ( is_wp_error( $term_ids ) || empty( $term_ids ) ) {
		return '';
	}

	$term_map = momentive_get_solution_term_map(); // term_id => solution_post_id

	$families = [];
	foreach ( $term_ids as $tid ) {
		if ( ! isset( $term_map[ $tid ] ) ) {
			continue;
		}
		$sol_id    = $term_map[ $tid ];
		$parent_id = wp_get_post_parent_id( $sol_id );
		$hub_id    = $parent_id ?: $sol_id; // the term may point at a hub or a child
		$families[ $hub_id ] = get_the_title( $hub_id );
	}

	// Only hint when there's exactly one family — multiple means ambiguous.
	if ( 1 === count( $families ) ) {
		return reset( $families );
	}
	return '';
}

/* -----------------------------------------------------------------------
 * The actual LLM call
 * ---------------------------------------------------------------------*/

/**
 * Return the set of solution IDs that require a stricter relevance bar.
 *
 * By default, the tagger asks the model to include a solution whenever the
 * content is substantively about that topic. Strict-mode solutions require
 * the content's *primary purpose* to be about that topic — a secondary
 * mention or passing benefit is not enough.
 *
 * Register a solution as strict by its post ID:
 *
 *   add_filter( 'momentive_strict_relevance_solution_ids', function( array $ids ): array {
 *       return array_merge( $ids, [ 1234, 5678 ] ); // post IDs of Solutions
 *   } );
 *
 * To resolve IDs from slugs at runtime (avoids hardcoding DB IDs):
 *
 *   add_filter( 'momentive_strict_relevance_solution_ids', function( array $ids ): array {
 *       $slugs = [ 'career-center-non-dues-revenue' ];
 *       foreach ( $slugs as $slug ) {
 *           $post = get_page_by_path( $slug, OBJECT, 'solutions' );
 *           if ( $post ) { $ids[] = $post->ID; }
 *       }
 *       return $ids;
 *   } );
 *
 * @return int[]
 */
function momentive_strict_relevance_solution_ids(): array {
	static $cache = null;
	if ( null === $cache ) {
		$cache = array_map( 'intval', (array) apply_filters( 'momentive_strict_relevance_solution_ids', [] ) );
	}
	return $cache;
}

/**
 * @param WP_Post                                            $post
 * @param array<int,array{id:int,name:string,description:string}> $candidates
 * @return int[]|null Matched solution IDs (possibly empty), or null on failure.
 */
function momentive_ask_llm_for_relevant_solutions( WP_Post $post, array $candidates ): ?array {
	$api_key = momentive_anthropic_api_key();
	if ( ! $api_key ) {
		error_log( 'Momentive relevance tagging: no Anthropic API key configured — define MOMENTIVE_ANTHROPIC_API_KEY in wp-config.php (see inc/resource-relevance.php).' );
		return null;
	}

	$body_text = mb_substr( wp_strip_all_tags( $post->post_content ), 0, 4000 );

	$strict_ids = momentive_strict_relevance_solution_ids();
	$max_tags   = momentive_relevance_max_tags();

	// Determine whether this post's category signals a preferred solution family.
	$preferred_family = momentive_resource_solution_family( $post );

	$solutions_list = implode( "\n", array_map(
		function ( array $c ) use ( $strict_ids, $preferred_family ): string {
			$flags = '';
			if ( in_array( $c['id'], $strict_ids, true ) ) {
				$flags .= ' [STRICT]';
			}
			if ( $preferred_family && $c['family'] === $preferred_family ) {
				$flags .= ' [PREFERRED]';
			}
			return sprintf( '- id:%d family:"%s" name:"%s"%s — %s', $c['id'], $c['family'], $c['name'], $flags, $c['description'] );
		},
		$candidates
	) );

	$strict_note = $strict_ids
		? "\nSolutions marked [STRICT] require an even higher bar: the content must be *primarily and explicitly* about that topic — do not include it merely because that topic is listed as a secondary benefit or briefly mentioned among other topics.\n"
		: '';

	$category_note = $preferred_family
		? "\nThis content is published under the \"{$preferred_family}\" solution family. Solutions marked [PREFERRED] belong to that family — give them priority when relevance is genuinely present, but do not include them merely because of the category match; the content must still be substantively about that specific solution topic.\n"
		: '';

	$prompt = "You are tagging a piece of marketing content with the specific solution pages it is genuinely relevant to.\n\n"
		. "## Tagging rules\n\n"
		. "Include a solution ONLY if a reader who landed on that solution's page would find this content directly and specifically useful for evaluating or implementing that solution.\n\n"
		. "Do NOT include a solution if:\n"
		. "- The topic is merely mentioned in passing, listed as one of many secondary benefits, or appears only in a concluding call-to-action.\n"
		. "- The content is a broad overview that touches many products/features — tag only the solutions it covers with meaningful depth.\n"
		. "- The connection is inferential (e.g. 'revenue is good, this feature helps revenue, therefore Non-Dues Revenue applies').\n\n"
		. "EXAMPLE: A post titled 'How to Promote Your Job Board' that spends two sentences noting that a job board generates non-dues revenue should NOT be tagged with Non-Dues Revenue; it should be tagged with Job Board and Recruitment Marketing. A post titled 'Top Ideas to Drive Non-Dues Revenue' that covers job boards as one of several revenue strategies SHOULD be tagged with Non-Dues Revenue.\n\n"
		. $strict_note
		. $category_note
		. "## Content\n\n"
		. "Title: {$post->post_title}\n"
		. "Excerpt: {$post->post_excerpt}\n"
		. "Body (may be truncated):\n{$body_text}\n\n"
		. "## Candidate solutions\n\n"
		. "Each candidate includes its solution family (the broader product area it belongs to), its specific name, and a short description.\n\n"
		. $solutions_list . "\n\n"
		. "Return ONLY a JSON array of at most {$max_tags} matching solution ids (integers), most relevant first. "
		. "Fewer is better — only include solutions where this content is specifically and directly useful to someone evaluating that solution. "
		. "Return [] if nothing is a clear match. Output nothing but the JSON array — no prose, no markdown fences.";

	$request_args = [
		'timeout' => 30,
		'headers' => [
			'x-api-key'         => $api_key,
			'anthropic-version' => '2023-06-01',
			'content-type'      => 'application/json',
		],
		'body'    => wp_json_encode( [
			'model'      => momentive_relevance_model(),
			'max_tokens' => 512,
			'messages'   => [
				[ 'role' => 'user', 'content' => $prompt ],
			],
		] ),
	];

	// Retry up to 3 attempts on 529 (API overloaded — transient). Other
	// non-200 codes are not transient and fail immediately.
	$max_attempts = 3;
	$response     = null;
	for ( $attempt = 1; $attempt <= $max_attempts; $attempt++ ) {
		$response = wp_remote_post( 'https://api.anthropic.com/v1/messages', $request_args );

		if ( is_wp_error( $response ) ) {
			error_log( 'Momentive relevance tagging: request failed for post ' . $post->ID . ' — ' . $response->get_error_message() );
			return null;
		}

		$code = wp_remote_retrieve_response_code( $response );
		if ( 200 === $code ) {
			break;
		}
		if ( 529 === $code && $attempt < $max_attempts ) {
			$delay = (int) pow( 2, $attempt ); // 2s, 4s
			error_log( sprintf(
				'Momentive relevance tagging: API overloaded (529) for post %d, attempt %d/%d — retrying in %ds.',
				$post->ID, $attempt, $max_attempts, $delay
			) );
			sleep( $delay );
			continue;
		}

		// Non-200 (and non-retryable 529) — log and bail.
		error_log( 'Momentive relevance tagging: API returned ' . $code . ' for post ' . $post->ID . ' — ' . wp_remote_retrieve_body( $response ) );
		return null;
	}

	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	$text = trim( (string) ( $data['content'][0]['text'] ?? '' ) );
	$text = trim( preg_replace( '/^```(?:json)?|```$/m', '', $text ) );

	$ids = json_decode( $text, true );
	if ( ! is_array( $ids ) ) {
		error_log( 'Momentive relevance tagging: could not parse model response for post ' . $post->ID . ': ' . $text );
		return null;
	}

	$valid_ids = wp_list_pluck( $candidates, 'id' );

	// array_intersect keeps $ids' order (the model's relevance ranking),
	// dropping anything that isn't an actual candidate ID (hallucination guard).
	// array_slice enforces the hard cap in case the model ignored the instruction.
	return array_values( array_slice( array_intersect( array_map( 'intval', $ids ), $valid_ids ), 0, momentive_relevance_max_tags() ) );
}

/**
 * Model used for relevance tagging. Overridable without a code change via a
 * MOMENTIVE_RELEVANCE_MODEL constant — a fast/cheap model is plenty for this
 * classification task.
 */
function momentive_relevance_model(): string {
	return defined( 'MOMENTIVE_RELEVANCE_MODEL' ) ? MOMENTIVE_RELEVANCE_MODEL : 'claude-haiku-4-5-20251001';
}

/**
 * Resolve the Anthropic API key. Prefers a wp-config.php constant; falls
 * back to a filter for sites that manage secrets another way (env var,
 * a secrets-manager plugin, etc.).
 */
function momentive_anthropic_api_key(): string {
	if ( defined( 'MOMENTIVE_ANTHROPIC_API_KEY' ) && MOMENTIVE_ANTHROPIC_API_KEY ) {
		return (string) MOMENTIVE_ANTHROPIC_API_KEY;
	}
	return (string) apply_filters( 'momentive_anthropic_api_key', '' );
}

/* -----------------------------------------------------------------------
 * Manual "Re-tag" escape hatch — bulk action on each resource post type's
 * list table. Clears the manual-override flag and forces a fresh AI pass,
 * e.g. after adding new child solutions that older content should now
 * consider.
 * ---------------------------------------------------------------------*/

add_action( 'admin_init', function (): void {
	foreach ( momentive_get_resource_post_types() as $post_type ) {
		add_filter( "bulk_actions-edit-{$post_type}", function ( array $actions ): array {
			$actions['momentive_retag_relevance'] = __( 'Re-tag Solution relevance (AI)', 'momentive' );
			return $actions;
		} );

		add_filter( "handle_bulk_actions-edit-{$post_type}", function ( string $redirect_to, string $action, array $post_ids ) {
			if ( 'momentive_retag_relevance' !== $action ) {
				return $redirect_to;
			}
			foreach ( $post_ids as $post_id ) {
				momentive_maybe_schedule_relevance_tagging( (int) $post_id, true );
			}
			return add_query_arg( 'momentive_retagged', count( $post_ids ), $redirect_to );
		}, 10, 3 );
	}
} );

add_action( 'admin_notices', function (): void {
	if ( empty( $_GET['momentive_retagged'] ) ) {
		return;
	}
	$count = (int) $_GET['momentive_retagged'];
	printf(
		'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
		esc_html( sprintf(
			/* translators: %d: number of posts queued */
			_n( 'Queued %d post for AI Solution-relevance re-tagging — check back in a minute.', 'Queued %d posts for AI Solution-relevance re-tagging — check back in a minute.', $count, 'momentive' ),
			$count
		) )
	);
} );
