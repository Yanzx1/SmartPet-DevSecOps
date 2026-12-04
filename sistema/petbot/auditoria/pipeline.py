import shutil
import argparse, pathlib, re, subprocess, sys, os, json
here=pathlib.Path(__file__).resolve().parent
p=argparse.ArgumentParser();p.add_argument('--target',type=pathlib.Path,default=here.parent);p.add_argument('--php',default=os.getenv('PHP','php'));p.add_argument('--node',default='node');p.add_argument('--out',type=pathlib.Path,default=here/'resultados');p.add_argument('--real',action='store_true');p.add_argument('--wp-load',default='C:/xampp/htdocs/wordpress/wp-load.php');a=p.parse_args();root=a.target.resolve();a.out.mkdir(parents=True,exist_ok=True)
status={};
def run(name,args):
 try:
  r=subprocess.run([str(x) for x in args],cwd=root,capture_output=True,text=True,encoding='utf-8',errors='replace');code=r.returncode;log=r.stdout+r.stderr
 except OSError as e:code=127;log=str(e)
 (a.out/(name+'.txt')).write_text(log,encoding='utf-8');print(name, 'PASS' if code==0 else 'FAIL',f'({code})');status[name]=code;return log
php_bin = shutil.which(a.php)
if php_bin is None:
    p.error('Ejecutable PHP no encontrado')
a.php = str(pathlib.Path(php_bin).resolve())
rutas_permitidas = [
    pathlib.Path("C:/xampp/php/php.exe").resolve()
] if os.name == "nt" else [
    pathlib.Path("/usr/bin/php").resolve(),
    pathlib.Path("/usr/local/bin/php").resolve()
]

if pathlib.Path(a.php).resolve() not in rutas_permitidas:
    p.error("Ejecutable PHP fuera de las rutas permitidas")

php_bin = a.php
phpfiles=sorted(root.rglob('*.php')); syntax=[]; errors=0
for f in phpfiles:
 try:
  # CLI local: ejecutable permitido, argumentos separados y shell=False.
  # nosemgrep: python.lang.security.audit.dangerous-subprocess-use-tainted-env-args.dangerous-subprocess-use-tainted-env-args
  r=subprocess.run([php_bin,'-l',str(f)],shell=False,capture_output=True,text=True,encoding='utf-8',errors='replace');syntax.append(str(f.relative_to(root))+' | '+r.stdout+r.stderr);errors+=r.returncode!=0
 except OSError as e:syntax.append(str(e));errors+=1
(a.out/'php-lint.txt').write_text(''.join(syntax)+f'Archivos: {len(phpfiles)}; errores: {errors}\n',encoding='utf-8');status['php-lint']=int(errors>0);print('PHP lint:',len(phpfiles),'archivos;',errors,'errores')
run('js-lint',[a.node,'--check',root/'assets/petbot.js'])
s=(root/'agent.php').read_text(encoding='utf-8');l=(root/'language.php').read_text(encoding='utf-8');w=(root/'smartpet-petbot.php').read_text(encoding='utf-8');tests=(root/'tests/pruebas.php').read_text(encoding='utf-8')
checks={
 'CS01 regex de especie duplicada':s.count('perr[a-z]*')>1,
 'CS02 lista stop con busco repetido':bool(re.search(r"\$stop=\[(.*?)\]",s,re.S) and re.search(r"\$stop=\[(.*?)\]",s,re.S).group(1).count("'busco'")>1),
 'CS03 lista de aliases alimentarios duplicada':s.count("['alimento','comida','croqueta','pienso','concentrado','food']")>1,
 'CS04 cupones definidos en dos módulos':'SMART10|DOGLOVER10' in l,
 'CS05 metadatos de trazabilidad repetidos':s.count("['tool_origin']=")>1,
 'VS01 supresión de errores de tiempo':'@set_time_limit' in w,
 'TS01 fixture sin reinicio por caso':'reset_fixture();' not in tests,
 'TS02 dependencias simuladas embebidas en suite':'function wp_remote_post' in tests,
 'TS03 nombre afirma búsqueda real':'con búsqueda real' in tests,
}
warn=sum(checks.values());report='\n'.join(('WARN' if v else 'OK')+' | '+k for k,v in checks.items())+f'\nAdvertencias de reglas específicas: {warn}/{len(checks)}\n';(a.out/'estatico.txt').write_text(report,encoding='utf-8');print(report);status['estatico']=int(warn>0)
run('pruebas',[a.php,root/'tests/pruebas.php',root/'agent.php']);run('regresion',[a.php,here/'regresion.php',root/'agent.php']);run('evaluacion-ia',[a.php,here/'evaluar.php',root/'agent.php'])
if a.real:run('evaluacion-real',[a.php,root/'auditoria/evaluar-real.php',a.wp_load])
(a.out/'estado.json').write_text(json.dumps(status,indent=2),encoding='utf-8');sys.exit(int(any(status.values())))
