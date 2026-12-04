#!/usr/bin/env python3
"""Erzeugt das PDF-Benutzerhandbuch des Club Manager aus handbuch.md.

Aufruf:   python3 docs/handbuch/build.py            -> docs/Club-Manager-Handbuch.pdf
          python3 docs/handbuch/build.py --out X.pdf

Voraussetzungen: pip install weasyprint markdown
Optionales Logo: docs/handbuch/logo.png (oder .jpg/.svg) wird auf der Titelseite verwendet.
Version und Datum werden automatisch aus club-manager.php bzw. dem heutigen Datum übernommen.
"""
import argparse, datetime, html, os, re, sys
from pathlib import Path

# Vereinsname und Ort für Titelseite und Fußzeile: per Umgebungsvariable CLUB_NAME / CLUB_PLACE setzen.
CLUB_NAME = os.environ.get('CLUB_NAME', 'Club Manager')
CLUB_PLACE = os.environ.get('CLUB_PLACE', '')

import markdown
from weasyprint import HTML

HERE = Path(__file__).resolve().parent
ROOT = HERE.parents[1]          # Plugin-Hauptordner
MONTHS = ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember']


def plugin_version():
    m = re.search(r"define\(\s*'TB_VERSION'\s*,\s*'([^']+)'", (ROOT / 'club-manager.php').read_text(encoding='utf-8'))
    return m.group(1) if m else '?'


def number_headings(body):
    """Nummeriert Kapitel (h1) und Abschnitte (h2) und sammelt das Inhaltsverzeichnis."""
    toc, n1, n2 = [], 0, 0

    def repl(m):
        nonlocal n1, n2
        lvl, hid, text = int(m.group(1)), m.group(2), m.group(3)
        if lvl == 1:
            n1 += 1; n2 = 0; num = f'{n1}'
        else:
            n2 += 1; num = f'{n1}.{n2}'
        toc.append((lvl, hid, num, re.sub(r'<[^>]+>', '', text)))
        return f'<h{lvl} id="{hid}"><span class="num">{num}</span><span class="t">{text}</span></h{lvl}>'

    body = re.sub(r'<h([12]) id="([^"]+)">(.*?)</h\1>', repl, body)
    return body, toc


def build(out):
    md = markdown.Markdown(extensions=['tables', 'toc', 'admonition', 'attr_list', 'fenced_code', 'sane_lists'])
    body = md.convert((HERE / 'handbuch.md').read_text(encoding='utf-8'))
    body, toc = number_headings(body)

    toc_html = '<div class="toc"><h1 class="toc-title">Inhalt</h1><ul>' + ''.join(
        f'<li class="l{lvl}"><a href="#{hid}">{num}&nbsp;&nbsp;{html.escape(text)}</a></li>' for lvl, hid, num, text in toc) + '</ul></div>'

    today = datetime.date.today()
    logo = next((p for p in (HERE / 'logo.png', HERE / 'logo.jpg', HERE / 'logo.jpeg', HERE / 'logo.svg') if p.exists()), None)
    cover = f'''<div class="cover">
        {f'<img class="logo" src="{logo.as_uri()}" alt="">' if logo else ''}
        <div class="band"><div class="kicker">Vereinssoftware</div><h1>Club Manager</h1>
        <div class="sub">Benutzerhandbuch für Vorstand und Helfer</div></div>
        <div class="club"><div class="name">{html.escape(CLUB_NAME)}</div><div class="place">{html.escape(CLUB_PLACE)}</div></div>
        <div class="meta"><span>Version {plugin_version()}</span><span>Stand: {today.day}. {MONTHS[today.month - 1]} {today.year}</span></div></div>'''

    doc = f'<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><title>Club Manager – Benutzerhandbuch</title>' \
          f'<meta name="author" content="{html.escape(CLUB_NAME)}"><meta name="description" content="Benutzerhandbuch Version {plugin_version()}">' \
          f'</head><body>{cover}{toc_html}{body}</body></html>'
    from weasyprint import CSS
    css = (HERE / 'style.css').read_text(encoding='utf-8').replace('Ihr Verein e.V.', CLUB_NAME.replace('"', ''))
    HTML(string=doc, base_url=str(HERE)).write_pdf(str(out), stylesheets=[CSS(string=css)])
    # Web-Fassung für die Hilfe im Club Manager (Verwaltung → Hilfe): derselbe Text, Inhaltsverzeichnis + Inhalt
    web = (f'<!-- Automatisch erzeugt von docs/handbuch/build.py – nicht von Hand ändern. Version {plugin_version()} -->\n'
           f'<div class="tbh-meta" data-version="{plugin_version()}" data-date="{today.day}. {MONTHS[today.month - 1]} {today.year}"></div>\n'
           f'<nav class="tbh-toc"><ul>' + ''.join(f'<li class="l{lvl}"><a href="#{hid}">{num}&nbsp;{html.escape(text)}</a></li>' for lvl, hid, num, text in toc) + '</ul></nav>\n'
           f'<article class="tbh-body">{body}</article>\n')
    (HERE / 'handbuch-web.html').write_text(web, encoding='utf-8')
    return out


if __name__ == '__main__':
    ap = argparse.ArgumentParser()
    ap.add_argument('--out', default=str(ROOT / 'docs' / 'Club-Manager-Handbuch.pdf'))
    a = ap.parse_args()
    path = build(Path(a.out))
    print('PDF erzeugt:', path)
