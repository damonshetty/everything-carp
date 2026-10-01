B=http://localhost
declare -A U=(
 [places]="$B/places/"
 [carp]="$B/places/?species=carp"
 [cheshire]="$B/places/tags/cheshire/"
 [nearme]="$B/search/?geodir_search=1&stype=gd_place&s=&snear=&sgeo_lat=52.40680&sgeo_lon=-1.51970&dist=25"
 [postcode]="$B/search/?geodir_search=1&stype=gd_place&s=&snear=DN9+3NT&sgeo_lat=53.49221&sgeo_lon=-0.96179&dist=25"
 [bankend]="$B/search/?geodir_search=1&stype=gd_place&snear=&sgeo_lat=&sgeo_lon=&s=bank+end"
)
EV='(()=>{const o=[...document.querySelectorAll(".uf-lmap .uf-clu-o")].reduce((a,e)=>a+(+e.textContent||0),0);const n=[...document.querySelectorAll(".uf-lmap .uf-clu-n")].reduce((a,e)=>a+(+e.dataset.n||0),0);const p=document.querySelectorAll(".uf-lmap .uf-pin").length,d=document.querySelectorAll(".uf-lmap .uf-dot2").length;return {pins:p,numClustered:n,dots:d,otherClustered:o,total:p+n+d+o,h1:document.querySelector("h1").textContent,count:document.querySelector(".uf-count").textContent}})()'
J="["
for k in "${!U[@]}"; do
 J+="{\"url\":\"${U[$k]}\",\"w\":1280,\"h\":900,\"out\":\"listings-$k-1280.png\",\"full\":true,\"nogrow\":true,\"eval\":$(python3 -c 'import json,sys;print(json.dumps(sys.argv[1]))' "$EV")},"
 J+="{\"url\":\"${U[$k]}\",\"w\":390,\"h\":844,\"out\":\"listings-$k-390.png\",\"full\":true},"
 J+="{\"url\":\"${U[$k]}\",\"w\":390,\"h\":844,\"out\":\"listings-$k-390-map.png\",\"click\":\".uf-maptog\",\"eval\":$(python3 -c 'import json,sys;print(json.dumps(sys.argv[1]))' "$EV")},"
done
J="${J%,}]"
node shoot.js "$J"
