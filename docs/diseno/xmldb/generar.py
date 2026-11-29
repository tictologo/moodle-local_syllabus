import sys, os, html
sys.path.insert(0, os.path.dirname(__file__))
from esquema import tables
P='local_syllabus_'
out=sys.argv[1]
def fq(n): return 'user' if n=='user' else P+n
# ---------- XMLDB ----------
x=['<?xml version="1.0" encoding="UTF-8" ?>',
'<XMLDB PATH="local/syllabus/db" VERSION="20261129" COMMENT="XMLDB file for Moodle local/syllabus"',
'    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"',
'    xsi:noNamespaceSchemaLocation="../../../lib/xmldb/xmldb.xsd"','>','  <TABLES>']
def e(s): return html.escape(s, quote=True)
for grp,name,comment,just,fields,uniq,idx in tables:
    x.append(f'    <TABLE NAME="{P+name}" COMMENT="{e(comment)}">')
    x.append('      <FIELDS>')
    x.append('        <FIELD NAME="id" TYPE="int" LENGTH="10" NOTNULL="true" SEQUENCE="true"/>')
    for (fn,ty,ln,nn,df,cm,ref) in fields:
        a=f'NAME="{fn}" TYPE="{ty}"'
        if ln: a+=f' LENGTH="{ln}"'
        a+=f' NOTNULL="{"true" if nn else "false"}"'
        if df is not None: a+=f' DEFAULT="{df}"'
        a+=' SEQUENCE="false"'
        x.append(f'        <FIELD {a} COMMENT="{e(cm)}"/>')
    x.append('      </FIELDS>')
    x.append('      <KEYS>')
    x.append('        <KEY NAME="primary" TYPE="primary" FIELDS="id"/>')
    single_unique={u[0] for u in uniq if len(u)==1}
    fks={f[0] for f in fields if f[6]}
    for (fn,ty,ln,nn,df,cm,ref) in fields:
        if ref:
            kt='foreign-unique' if fn in single_unique else 'foreign'
            x.append(f'        <KEY NAME="{fn}" TYPE="{kt}" FIELDS="{fn}" REFTABLE="{fq(ref)}" REFFIELDS="id"/>')
    x.append('      </KEYS>')
    ilines=[]
    for u in uniq:
        if len(u)==1 and u[0] in fks: continue
        ilines.append(f'        <INDEX NAME="{"-".join(u)}" UNIQUE="true" FIELDS="{", ".join(u)}"/>')
    for i in idx:
        if len(i)==1 and i[0] in fks: continue
        ilines.append(f'        <INDEX NAME="{"-".join(i)}" UNIQUE="false" FIELDS="{", ".join(i)}"/>')
    if ilines:
        x.append('      <INDEXES>'); x+=ilines; x.append('      </INDEXES>')
    x.append('    </TABLE>')
x+=['  </TABLES>','</XMLDB>','']
# Desde la fase 4 el XMLDB va directo al plugin: db/install.xml en la raíz del repositorio.
dbdir=os.path.join(os.path.dirname(os.path.abspath(__file__)),'..','..','..','db')
os.makedirs(dbdir,exist_ok=True)
open(os.path.join(dbdir,'install.xml'),'w',encoding='utf-8').write('\n'.join(x))
# ---------- Diccionario ----------
d=['# Diccionario de datos','',
'Modelo físico propuesto para `local_syllabus` (fase 3, 28 nov 2026). Generado desde una sola fuente junto con `erd.md` y `db/install.xml` del plugin, así que los tres coinciden. Estado: **aprobado (D-046)**.','',
'Convenciones: todas las tablas llevan el prefijo `local_syllabus_` y una clave `id` autonumérica; las fechas son enteros epoch en servidor y se interpretan en America/Bogota (D-036); `0` significa «sin referencia» en claves foráneas opcionales (convención de Moodle); los textos JSON son listas o instantáneas que no se consultan por SQL. Las claves foráneas no las impone la base de datos (comportamiento de Moodle): las garantizan los servicios.','',
f'**{len(tables)} tablas** en {len(dict.fromkeys(t[0] for t in tables))} grupos. Nombres verificados contra el límite de 53 caracteres de XMLDB y contra las palabras reservadas de MySQL, PostgreSQL, SQL Server y Oracle de Moodle 4.5 (`lib/ddl/*_sql_generator.php`).','',
'## Índice','','| Grupo | Tabla | Para qué | Justificación |','| --- | --- | --- | --- |']
for t in tables: d.append(f'| {t[0]} | [`{P+t[1]}`](#{(P+t[1]).replace("_","_")}) | {t[2]} | {t[3]} |')
cur=None
for grp,name,comment,just,fields,uniq,idx in tables:
    if grp!=cur: d+=['',f'## {grp}']; cur=grp
    d+=['',f'### {P+name}','',f'{comment} {just}','','| Campo | Tipo | Nulo | Defecto | Descripción |','| --- | --- | --- | --- | --- |','| id | int(10) | no | secuencia | Clave primaria. |']
    for (fn,ty,ln,nn,df,cm,ref) in fields:
        tt=f'{ty}({ln})' if ln else ty
        r=f' → `{fq(ref)}`' if ref else ''
        d.append(f'| {fn} | {tt} | {"no" if nn else "sí"} | {df if df is not None else "—"} | {cm}{r} |')
    if uniq: d.append(''); d.append('Únicos: '+'; '.join('('+', '.join(u)+')' for u in uniq)+'.')
    if idx: d.append(''); d.append('Índices: '+'; '.join('('+', '.join(i)+')' for i in idx)+'.')
open(out+'/diccionario-datos.md','w',encoding='utf-8').write('\n'.join(d)+'\n')
# ---------- ERD ----------
g=['# Modelo entidad-relación','','Diagrama generado desde la misma fuente que `diccionario-datos.md` y `db/install.xml` del plugin. Se omiten `id`, fechas y `usermodified`; las relaciones con `user` (Moodle) no se dibujan para no saturar el diagrama. Una relación `}o--||` se lee «muchos a uno».','']
cur=None
groups={}
for t in tables: groups.setdefault(t[0],[]).append(t)
for grp,ts in groups.items():
    names={t[1] for t in ts}
    g+=[f'## {grp}','','```mermaid','erDiagram']
    for grp_,name,comment,just,fields,uniq,idx in ts:
        g.append(f'    {name} {{')
        for (fn,ty,ln,nn,df,cm,ref) in fields:
            if fn in ('timecreated','timemodified','usermodified'): continue
            g.append(f'        {ty} {fn}{" FK" if ref else ""}')
        g.append('    }')
    seen=set()
    for grp_,name,comment,just,fields,uniq,idx in ts:
        for (fn,ty,ln,nn,df,cm,ref) in fields:
            if ref and ref!='user' and (ref in names or True):
                k=(name,ref,fn)
                if k in seen: continue
                seen.add(k)
                g.append(f'    {name} }}o--|| {ref} : "{fn}"')
    g+=['```','']
open(out+'/erd.md','w',encoding='utf-8').write('\n'.join(g))
print('ok',len(tables))
