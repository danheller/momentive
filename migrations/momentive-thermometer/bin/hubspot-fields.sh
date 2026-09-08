#!/bin/bash
# HubSpot Fields Utility Script
# Usage: ./bin/hubspot-fields.sh [search_term]

# Get token from WordPress
cd "$(dirname "$0")/.."
WP_ROOT="../../.."
TOKEN=$(wp option get momentive_thermometer_hubspot_token --path="$WP_ROOT" 2>/dev/null)

if [ -z "$TOKEN" ]; then
    echo "❌ Error: HubSpot token not configured"
    echo "Configure it in: WordPress Admin → Thermometer → Settings"
    exit 1
fi

# If no search term provided, show usage
if [ -z "$1" ]; then
    echo "🔍 HubSpot Fields Utility"
    echo ""
    echo "Usage:"
    echo "  $0 search_term    - Search for fields by name/label"
    echo "  $0 all            - Show all fields (1063 fields)"
    echo "  $0 standard       - Show standard fields only"
    echo "  $0 utm            - Show UTM tracking fields"
    echo "  $0 conversion     - Show conversion tracking fields"
    echo ""
    echo "Examples:"
    echo "  $0 email"
    echo "  $0 phone"
    echo "  $0 standard"
    exit 0
fi

# Make API request
RESPONSE=$(curl -s -H "Authorization: Bearer $TOKEN" \
                  -H "Content-Type: application/json" \
                  "https://api.hubapi.com/crm/v3/properties/contacts")

# Check if request was successful
if [ -z "$RESPONSE" ]; then
    echo "❌ Error: Failed to connect to HubSpot API"
    exit 1
fi

# Process based on command
case "$1" in
    all)
        echo "📋 All HubSpot Contact Fields (Total: $(echo "$RESPONSE" | jq -r '.results | length'))"
        echo ""
        echo "$RESPONSE" | jq -r '.results[] | "\(.name)|\(.label)|\(.type)|\(.fieldType)"' | column -t -s '|'
        ;;

    standard)
        echo "📋 Standard HubSpot Contact Fields"
        echo ""
        echo "$RESPONSE" | jq -r '.results[] | select(.name | test("^(firstname|lastname|email|phone|mobilephone|company|jobtitle|website|address|city|state|zip|country|industry|lifecyclestage|hs_lead_status|message)$")) | "\(.name)|\(.label)|\(.type)|\(.fieldType)"' | column -t -s '|'
        ;;

    utm)
        echo "🎯 UTM and Tracking Fields"
        echo ""
        echo "$RESPONSE" | jq -r '.results[] | select(.name | test("utm|source|campaign|medium|referrer|hs_analytics"; "i")) | "\(.name)|\(.label)|\(.type)"' | head -50 | column -t -s '|'
        ;;

    conversion)
        echo "📈 Conversion and Form Fields"
        echo ""
        echo "$RESPONSE" | jq -r '.results[] | select(.name | test("conversion|form|submit"; "i")) | "\(.name)|\(.label)|\(.type)"' | head -30 | column -t -s '|'
        ;;

    *)
        echo "🔍 Searching for: $1"
        echo ""
        RESULTS=$(echo "$RESPONSE" | jq -r ".results[] | select(.name | test(\"$1\"; \"i\")) | \"\(.name)|\(.label)|\(.type)|\(.fieldType)\"")

        if [ -z "$RESULTS" ]; then
            echo "❌ No fields found matching: $1"
            echo ""
            echo "Try:"
            echo "  $0 standard    - View standard fields"
            echo "  $0 all         - View all fields"
        else
            COUNT=$(echo "$RESULTS" | wc -l | xargs)
            echo "Found $COUNT field(s):"
            echo ""
            echo "$RESULTS" | column -t -s '|'
        fi
        ;;
esac
