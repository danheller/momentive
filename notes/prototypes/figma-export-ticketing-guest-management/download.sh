#!/bin/bash
# Run from this folder. Figma asset URLs are short-lived; if curl fails, ask Claude to regenerate.
cd "$(dirname "$0")"
g(){ mkdir -p "$1"; curl -f -L -sS -o "$1/$2" "$3" && echo "ok $1/$2"; }
B=https://www.figma.com/api/mcp/asset
# 01 hero
g 01-hero export.png $B/f244cb6c-6381-4d0b-ac49-6ce46263dd10.png
g 01-hero raw_1.jpeg $B/f61f0a90-2c04-4981-8eab-64896fba8238
g 01-hero raw_2.jpeg $B/6a173ea4-20fd-433a-a91f-ef0e621bbbd3
g 01-hero raw_3.jpeg $B/f0c9929a-320a-48c6-8ec5-52a3df224528
g 01-hero raw_4.png  $B/91626824-5f58-485b-8d49-3e0508a7679c
g 01-hero raw_5.jpeg $B/77d5f3c6-dd76-4ad5-a742-539830bf3919
g 01-hero raw_6.png  $B/e048c131-3ec2-4694-8828-b392774fba7e
g 01-hero raw_7.png  $B/cc097d5c-e0b3-4da8-bc29-901ee3bae06f
g 01-hero raw_8.jpeg $B/7f6f0a7a-2de1-4bec-b178-5c874978a1d9
g 01-hero raw_9.png  $B/9eadc3a4-45ab-41ea-893e-ef4770582292
g 01-hero raw_10.png $B/7f227727-aaa4-4c1e-8612-ad6fc6e03a54
# 02-06 zig-zags
g 02-zigzag-1 export.png $B/a4b007f5-a2a7-475d-92e7-097638a37b13.png
g 02-zigzag-1 raw_1.jpeg $B/9c31899a-ed68-4eb2-a2c5-d8d1cb795d6d
g 02-zigzag-1 raw_2.jpeg $B/be3a03d4-1ae2-4a57-a5e8-f2e92054f76f
g 03-zigzag-2 export.png $B/2aabb705-0e2c-4803-8740-d05ce5962bef.png
g 03-zigzag-2 raw_1.jpeg $B/25fbe7d4-74a1-4357-bce3-a33940c33135
g 03-zigzag-2 raw_2.jpeg $B/5d3f655d-d2a7-48c5-abe9-074c76493aea
g 04-zigzag-3 export.png $B/7867a99c-750e-4a34-aa71-974112ff99d1.png
g 04-zigzag-3 raw_1.jpeg $B/c1cf8dff-7317-486e-906b-5026d4f3e6bf
g 04-zigzag-3 raw_2.jpeg $B/88a2ed08-8c88-4850-a6aa-12dbbb02cc65
g 05-zigzag-4 export.png $B/e5ad6718-74cb-4360-8ff0-98cf2b6acf88.png
g 05-zigzag-4 raw_1.jpeg $B/68d10657-5ba8-405e-868d-82a56e97f526
g 05-zigzag-4 raw_2.jpeg $B/8468b1a3-e1e3-4394-9270-a41ab05c220c
g 06-zigzag-5 export.png $B/209b95aa-9e76-4439-8b5f-e42a5b79326b.png
g 06-zigzag-5 raw_1.jpeg $B/0adbde54-46b4-405c-923d-98f88f3b5300
g 06-zigzag-5 raw_2.jpeg $B/3ba29d2b-e838-4a6a-9a49-4e6f8e3e86eb
