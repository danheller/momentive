#!/bin/bash
# Downloads the Figma assets for "Auctions & Mobile Bidding Page" (node 20940:47778).
# The URLs are short-lived: run this soon after it was generated. Re-ask Claude for a fresh copy if curl returns errors.
cd "$(dirname "$0")"
A=https://www.figma.com/api/mcp/asset
dl(){ d=$1; shift; mkdir -p "$d"; i=1; for u in "$@"; do ext=${u##*|}; url=${u%|*}; curl -sf -L -o "$d/$(printf %02d $i).$ext" "$url" && echo "ok   $d/$(printf %02d $i).$ext" || echo "FAIL $d/$i"; i=$((i+1)); done; }
# file 01 in each folder = flat PNG render of the whole section; the rest are the original source images
dl 01-hero "$A/97964341-5263-4734-b803-c16c40f7f9ee.png|png" "$A/38869bf6-42c3-4356-a4b1-682c2424558b|jpg" "$A/e412f8aa-3ee2-4002-8a6a-dc0f13c932d9|png" "$A/27dc88eb-55cb-4d3b-9809-2d0fd527db09|jpg" "$A/4068f727-869f-4dc8-b4fb-18b14e4db375|jpg" "$A/e46de528-c7d3-4633-90f0-7b59824f4954|jpg" "$A/bf3ecde3-f110-4b35-a90e-e0dfcbe31a70|jpg" "$A/35d63c8e-0b08-45e4-9122-2f7fb30663e4|jpg" "$A/7541dc35-42d6-4860-a4cd-d2f764bc8a2f|png"
dl 02-zigzag-1 "$A/7d9c2d96-c464-4a56-a11b-bf004fcfbc63.png|png" "$A/e0248ba1-6ab1-42ca-a04b-fdb1031565bd|png" "$A/0bcec3d8-2866-4e8d-bbbe-ad480306aadd|png"
dl 03-zigzag-2 "$A/439db01f-81a2-494b-8b77-1e9485b5d4b9.png|png" "$A/1f80282f-c04e-4f94-b719-bdd5fa0c9211|jpg" "$A/815704b0-9b5a-4a59-b9f3-07455f000188|jpg" "$A/06f185af-1cbb-4359-b54b-f43469bbacd9|jpg" "$A/18870e6a-1851-4ad6-a816-97bfb6f4b08b|jpg"
dl 04-zigzag-3 "$A/d0cc27a6-3444-47b1-8388-fcb0c3184cce.png|png" "$A/97c560a0-5f80-4d8d-8491-54ae2d71ffbc|jpg" "$A/e01e7605-b852-4762-9437-172241c0dd54|jpg"
dl 05-zigzag-4-laptop "$A/7b7118bf-8f0e-4c5e-9035-2b496c4f4e5d.png|png" "$A/603e9f9e-27ac-422c-8540-a37acaa7a3b1|jpg" "$A/f5ed3e57-92ca-4b78-a6a4-d808a1b33d11|png" "$A/fc6cdc0d-320c-4bb0-9832-17d667911d2c|jpg" "$A/f4536b42-ad0f-4963-88d2-7e5440f5a349|jpg" "$A/b26484a2-3f05-4e3d-8ee2-419ad8b51302|jpg" "$A/e0df2bc9-80e5-476f-a21f-f0a2ffd5588e|jpg" "$A/06e3e791-d553-418a-a795-1d09b81c51c2|jpg" "$A/36ed53dc-06c4-4192-8662-4f03e42d2f5c|jpg" "$A/bd95f6dd-c172-4992-afc3-5e94ee50bf9c|png" "$A/f4eefbb7-16fa-42ac-8cf2-102bf4351983|png" "$A/1f096f4a-d8da-43e8-ac18-8ea4958ae10c|png" "$A/60eef67d-d2fb-4a83-a582-9a3a4ead9643|jpg"
dl 06-zigzag-5 "$A/1d8b58ca-5028-4617-8f40-b72710e48c12.png|png" "$A/7649d214-4bef-41c3-8cd1-427389774bf8|jpg" "$A/21396ca0-5695-40b4-b56a-b3934a2941a8|jpg"
echo done
