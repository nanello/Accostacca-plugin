"""Lint, contract tests, JS syntax and fail-closed bridge checks without a WordPress database."""
from pathlib import Path
import argparse,subprocess,json,os,tempfile,re
ROOT=Path(__file__).resolve().parents[1]
parser=argparse.ArgumentParser();parser.add_argument('--php',default='php');args=parser.parse_args()
def run(command,**kwargs):
    result=subprocess.run(command,capture_output=True,timeout=60,**kwargs)
    if result.returncode:raise RuntimeError((result.stdout+result.stderr).decode('utf-8',errors='replace'))
    return result.stdout.decode('utf-8',errors='replace')
php_files=list((ROOT/'plugin').rglob('*.php'))+list((ROOT/'bridge').rglob('*.php'))
for path in php_files:run([args.php,'-n','-l',str(path)])
js_files=[p for p in (ROOT/'plugin').rglob('*.js') if '.min.' not in p.name]
for path in js_files:run(['node','--check',str(path)])
contract=json.loads(run([args.php,'-n',str(ROOT/'tests/neutral-brand.php')]))
assert contract['ok']
inline_count=0
with tempfile.TemporaryDirectory() as temporary:
    html=Path(temporary)/'forms.html'
    run([args.php,'-n',str(ROOT/'tests/neutral-brand.php'),str(html)])
    for script in re.findall(r'<script\b[^>]*>(.*?)</script>',html.read_text(encoding='utf-8'),re.S|re.I):
        if not script.strip():continue
        file=Path(temporary)/f'inline-{inline_count}.js';file.write_text(script,encoding='utf-8');run(['node','--check',str(file)]);inline_count+=1
bridge=ROOT/'bridge/api-prenotazioni.example.php'
assert bridge.read_text().index('hash_equals($secret,$provided)')<bridge.read_text().index("require __DIR__.'/wp-load.php'")
for secret,provided,status in [('',None,503),('test-only-'+'x'*40,None,401),('test-only-'+'x'*40,'wrong',401)]:
    env=os.environ.copy();env['ACCOSTA_API_KEY']=secret
    code="register_shutdown_function(function(){file_put_contents('php://stderr','HTTP='.http_response_code());});$_SERVER['HTTPS']='on';$_SERVER['REQUEST_METHOD']='GET';"
    if provided is not None:code+="$_SERVER['HTTP_X_API_KEY']="+json.dumps(provided)+";"
    code+='require '+json.dumps(str(bridge).replace('\\','/'))+';'
    p=subprocess.run([args.php,'-n','-r',code],capture_output=True,env=env,timeout=15)
    assert f'HTTP={status}'.encode() in p.stderr,(p.stdout,p.stderr)
    assert b'wp-load' not in p.stderr,'Rejected request bootstrapped WordPress'
with tempfile.TemporaryDirectory() as temporary:
    fake=Path(temporary);(fake/'api.php').write_bytes(bridge.read_bytes())
    (fake/'wp-load.php').write_text('<?php class AC_Brand {} class GP_Reception {public static function handle(){echo "accepted";}}',encoding='utf-8')
    for https,origin,allowed,status in [('on','','',200),('on','https://front.example.invalid','https://front.example.invalid',200),('on','https://other.example.invalid','',403),('off','','',403)]:
        env=os.environ.copy();env['ACCOSTA_API_KEY']='test-only-'+'x'*40;env['ACCOSTA_ALLOWED_ORIGIN']=allowed
        code="register_shutdown_function(function(){file_put_contents('php://stderr','HTTP='.(http_response_code()?:200));});"
        code+="$_SERVER['HTTPS']="+json.dumps(https)+";$_SERVER['REQUEST_METHOD']='GET';$_SERVER['HTTP_X_API_KEY']="+json.dumps(env['ACCOSTA_API_KEY'])+";$_SERVER['HTTP_ORIGIN']="+json.dumps(origin)+";require "+json.dumps(str(fake/'api.php').replace('\\','/'))+';'
        p=subprocess.run([args.php,'-n','-r',code],capture_output=True,env=env,timeout=15)
        assert f'HTTP={status}'.encode() in p.stderr,(p.stdout,p.stderr)
        assert (b'accepted' in p.stdout)==(status==200)
result=dict(ok=True,php_linted=len(php_files),js_checked=len(js_files),inline_scripts_checked=inline_count,contract_checks=contract['checks'],bridge_auth_checks=7,neutral_contact_defaults=True,real_database_used=False,emails_sent=False)
(ROOT/'release').mkdir(exist_ok=True)
(ROOT/'release/check-results.json').write_text(json.dumps(result,indent=2),encoding='utf-8')
print(json.dumps(result))
