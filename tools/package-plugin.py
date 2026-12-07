"""Build installable plugin and corresponding source archive with hash manifest."""
from pathlib import Path
import json,hashlib,zipfile,shutil,re
ROOT=Path(__file__).resolve().parents[1];VERSION='3.8.1'
plugin=ROOT/'plugin/accosta-cca-plugin'
assert re.search(r'Version:\s*'+re.escape(VERSION), (plugin/'accosta-cca-plugin.php').read_text(encoding='utf-8'))
report=json.loads((ROOT/'release/check-results.json').read_text());assert report['ok']
out=ROOT/f'release/Accosta-cca-plugin-{VERSION}';out.mkdir(exist_ok=True)
def archive(path,items,prefix):
    with zipfile.ZipFile(path,'w',zipfile.ZIP_DEFLATED) as z:
        for file,relative in items:
            assert file.suffix.lower() not in {'.sql','.sqlite3','.db','.log','.csv','.xlsx','.exe','.bak'},relative
            assert file.name!='wp-config.php',relative
            z.write(file,prefix+relative.as_posix())
    with zipfile.ZipFile(path) as z:assert z.testzip() is None
archive(out/f'Accosta-cca-plugin-{VERSION}.zip',[(p,p.relative_to(plugin)) for p in sorted(plugin.rglob('*')) if p.is_file()],'accosta-cca-plugin/')
allowed={'plugin','bridge','docs','tools','tests'};files=[]
for path in sorted(ROOT.rglob('*')):
    relative=path.relative_to(ROOT)
    if not path.is_file() or any(p in {'.git','__pycache__','release'} for p in relative.parts):continue
    if len(relative.parts)>1 and relative.parts[0] not in allowed:continue
    if path.suffix=='.zip':continue
    files.append((path,relative))
archive(out/f'Accosta-cca-plugin-{VERSION}-sorgenti.zip',files,f'accostacca-plugin-{VERSION}/')
for name in ['LICENSE','NOTICE']:shutil.copy2(ROOT/name,out/name)
shutil.copy2(ROOT/'bridge/api-prenotazioni.example.php',out/'api-prenotazioni.example.php')
(out/'LEGGIMI.txt').write_text('Accosta ccà Plugin '+VERSION+'\n\nInstallare Accosta-cca-plugin-'+VERSION+'.zip da WordPress > Plugin > Carica plugin.\nConfigurare Prenotazioni Garage > Dati attività, pagine/shortcode, posta e cron.\nIl pacchetto sorgenti serve per sviluppo e redistribuzione.\nIl bridge è solo un esempio separato: leggere docs/BRIDGE.md prima di usarlo.\nNessuna chiave API o configurazione privata è inclusa.\nLa logica tariffaria della base è mantenuta: verificare le condizioni per la propria attività.\n',encoding='utf-8')
manifest=dict(version=VERSION,files={p.name:dict(bytes=p.stat().st_size,sha256=hashlib.sha256(p.read_bytes()).hexdigest()) for p in out.iterdir() if p.is_file() and p.name!='MANIFEST.json'})
(out/'MANIFEST.json').write_text(json.dumps(manifest,indent=2),encoding='utf-8')
print(out)
