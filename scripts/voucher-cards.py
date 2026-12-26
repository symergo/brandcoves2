"""
The share cards of the voucher pages (public/cards/voucher-<lang>.png, 1200x630).

The closed ticket on the dark table, saying "for you": what WhatsApp and
other apps show for a voucher link. Generic on purpose: the name and the promise
are not in it (the image URL is not secret, and the promise is the surprise),
and the voucher's own link is never in an image URL. Drawn once with headless
Chrome from the vouchers' own fonts; run again after changing a line:

    python -I scripts/voucher-cards.py

Fonts from resources/fonts; the HTML goes to a temporary folder.
"""
import os, shutil, subprocess, sys, tempfile
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, 'public', 'cards')
D = tempfile.mkdtemp()
for f in ['barlow-condensed/barlow-condensed-800-latin.woff2', 'barlow-condensed/barlow-condensed-800-latin-ext.woff2', 'inter/inter-latin-600-normal.woff2']:
    shutil.copy(os.path.join(ROOT, 'resources', 'fonts', f), D)
CHROME = r"C:\Program Files\Google\Chrome\Application\chrome.exe"
T = {
  'nl': ('Voor', 'jou', 'Scheur hier af', 'Iemand heeft iets voor je.', 'Bonnen'),
  'en': ('For', 'you', 'Tear here', 'Someone has something for you.', 'Vouchers'),
  'fr': ('Pour', 'toi', 'Déchire ici', 'Quelqu’un a quelque chose pour toi.', 'Bons'),
  'es': ('Para', 'ti', 'Rompe aquí', 'Alguien tiene algo para ti.', 'Vales'),
}
CSS = """
@font-face{font-family:'BC';font-weight:800;src:url(barlow-condensed-800-latin.woff2) format('woff2');unicode-range:U+0000-00FF,U+2019,U+2192}
@font-face{font-family:'BC';font-weight:800;src:url(barlow-condensed-800-latin-ext.woff2) format('woff2');unicode-range:U+0100-02FF}
@font-face{font-family:'In';font-weight:600;src:url(inter-latin-600-normal.woff2) format('woff2')}
*{box-sizing:border-box;margin:0}
html,body{width:1200px;height:630px;overflow:hidden}
body{background:#1b1a17;color:#f2efe9;font-family:'In',sans-serif;position:relative}
.c{font-family:'BC';font-weight:800;text-transform:uppercase;letter-spacing:-0.01em}
.brand{position:absolute;left:72px;top:64px;font-size:30px;font-weight:600;letter-spacing:-0.02em}
.brand span{color:#9c968c;font-weight:600;margin-left:14px}
.line{position:absolute;left:72px;bottom:96px;width:500px;font-size:92px;line-height:.9}
.ticket{position:absolute;right:120px;top:58px;width:400px;transform:rotate(-3deg);background:#ffd60a;color:#14130f}
.body{position:relative;height:350px;padding:30px 34px 24px;display:flex;flex-direction:column}
.rule{position:absolute;inset:12px 12px 0 12px;border:2px solid #14130f;border-bottom:0}
.top{display:flex;justify-content:space-between;font-size:17px;font-weight:600}
.for{margin-top:auto;font-size:22px;font-weight:600}
.name{font-size:150px;line-height:.82}
.foot{margin-top:16px;border-top:2px solid #14130f;padding-top:10px;font-size:18px;font-weight:600;display:flex;justify-content:space-between}
.perf{position:relative;height:22px}
.perf:before{content:'';position:absolute;left:22px;right:22px;top:9px;border-top:5px dotted #14130f}
.notch{position:absolute;top:-2px;width:26px;height:26px;border-radius:50%;background:#1b1a17}
.stub{position:relative;height:120px;padding:0 34px;display:flex;align-items:center;justify-content:space-between}
.stub .rule{inset:0 12px 12px 12px;border:2px solid #14130f;border-top:0}
.stub b{font-size:46px;line-height:.9;white-space:nowrap}
"""
for lang,(f,n,tear,line,word) in T.items():
    html = f"""<!doctype html><html lang="{lang}"><head><meta charset="utf-8"><style>{CSS}</style></head><body>
<div class="brand">GiftCoves<span>{word}</span></div>
<div class="line c" style="font-size:{92 if len(line) < 28 else 76}px">{line}</div>
<div class="ticket"><div class="body"><div class="rule"></div><div class="top"><span>GiftCoves</span><span>{word.lower()}</span></div>
<div class="for">{f}</div><div class="name c">{n}</div><div class="foot"><span>&nbsp;</span><span>&nbsp;</span></div></div>
<div class="perf"><div class="notch" style="left:-13px"></div><div class="notch" style="right:-13px"></div></div>
<div class="stub"><div class="rule"></div><b class="c">{tear}</b><svg width="64" height="34" viewBox="0 0 64 34"><path d="M2 17H58M42 3L60 17L42 31" fill="none" stroke="#14130f" stroke-width="5"/></svg></div></div>
</body></html>"""
    p = os.path.join(D, f'card-{lang}.html')
    open(p,'w',encoding='utf-8').write(html)
    out = os.path.join(OUT, f'voucher-{lang}.png')
    subprocess.run([CHROME,'--headless=new','--disable-gpu','--hide-scrollbars','--force-device-scale-factor=1','--window-size=1200,630',f'--screenshot={out}','--virtual-time-budget=3000','file:///'+p.replace('\\','/')],check=True,capture_output=True)
    print(lang, os.path.getsize(out))
