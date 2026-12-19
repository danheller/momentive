#!/bin/bash
# Run from anywhere. Figma asset URLs are short-lived; if curl fails, ask Claude to regenerate.
cd "$(dirname "$0")"
g(){ mkdir -p "$1"; curl -f -L -sS -o "$1/$2" "https://www.figma.com/api/mcp/asset/$3" && echo "ok $1/$2"; }
# 01 hero (donation form card + photos)
g 01-hero export.png 0c212f2b-fa31-472a-932d-ebedbf0cac2b.png
i=1; for h in 178bfc63-4869-44d3-b082-0e663383b043 92d32d25-2432-427c-952b-3dd17b134f2d 396bcb34-40c9-4934-8624-0cdfabe50198 e671b327-5fbb-4822-afcb-09569de0031b 15b1b069-1e91-4afa-967d-cce459489d06 04dbdb3a-7028-4ef0-9aeb-a2a037593cf7; do g 01-hero raw_$i.jpeg $h; i=$((i+1)); done
# 02 recurring giving ($100 M+ badge)
g 02-zigzag-1 export.png a94cc12a-016d-4eca-8759-b3c6a8b6af54.png
g 02-zigzag-1 raw_1.jpeg 86004723-edb2-49ee-8bed-70c6ea189aa8
g 02-zigzag-1 raw_2.jpeg 9a4a0bd4-858e-4d2f-a9ce-705290a3c7aa
# 03 (send badge)
g 03-zigzag-2 export.png 945cec2d-bd93-40d7-8f1d-c4478081cbd3.png
g 03-zigzag-2 raw_1.jpeg deb003dc-862c-4f74-b93b-267a7ef18168
g 03-zigzag-2 raw_2.jpeg 51819414-0f54-4c7c-b2ba-f18a102b96d1
# 04 phone + supporter avatars
g 04-zigzag-3 export.png 04b4073f-45b5-43d8-92cd-2d6ac1b8e92e.png
i=1; for h in 2f2f801c-560d-4bfd-a615-2c60963929d6 06817bbb-cc68-4af3-812d-94074fb05185 21a9f6ae-4a91-4f96-b36a-914561555046 3f2031d9-b22d-41d9-8345-6c0685112b51 29805d5e-ef53-4361-8dd4-0fbf75ff8f4c 028d32a9-ad56-4dcd-b56b-6c34fdfe8e0a 96c40db6-54aa-4322-93bc-835e00c98f13 9c94745b-b970-4e5d-a7f5-37689020e95e d662b8da-0862-4999-9f02-1d513e8d28e2 0e1138e3-5b6f-48e7-8389-e609592e6c4b; do g 04-zigzag-3 raw_$i.png $h; i=$((i+1)); done
# 05 thank-you message
g 05-zigzag-4 export.png 7c039314-bb62-4398-999a-14768b7a1151.png
g 05-zigzag-4 raw_1.png 4b45832a-9b41-48d4-9140-4b30a4770950
g 05-zigzag-4 raw_2.png f3eaaed4-f737-4369-b377-f24e4682921e
# 06 dashboard
g 06-zigzag-5 export.png ec29f5f7-9bbd-41ed-8f5f-95ad24e69ce7.png
