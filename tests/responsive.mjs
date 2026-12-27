import { chromium } from 'playwright';
import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import path from 'node:path';
import { pathToFileURL } from 'node:url';

const widths=[320,375,430,768,1024,1280,1440,1920,2560];
const browser=await chromium.launch({headless:true});
const report=[];
const url=process.env.AXIS_PREVIEW_URL||pathToFileURL(path.resolve('preview/index.html')).href;
await fs.mkdir('artifacts',{recursive:true});
try {
  for (const width of widths) {
    const context=await browser.newContext({viewport:{width,height:900},deviceScaleFactor:1});
    const page=await context.newPage();
    const cdp=await context.newCDPSession(page);
    const errors=[];
    page.on('pageerror',e=>errors.push(String(e)));
    const row={width,checks:[],errors};
    const check=async(name,fn)=>{try{await fn();row.checks.push({name,pass:true})}catch(e){row.checks.push({name,pass:false,error:String(e)})}};
    await page.goto(url,{waitUntil:'load'});
    const audit=async(label)=>{
      const metrics=await cdp.send('Page.getLayoutMetrics');
      const bounds=await page.evaluate(()=>({
        viewport:document.documentElement.clientWidth,scroll:document.documentElement.scrollWidth,
        logo:document.querySelector('.head .wordmark').getBoundingClientRect().toJSON(),
        tools:document.querySelector('.tools').getBoundingClientRect().toJSON(),
        title:document.querySelector('.feature h2,.article-top h1,.archive-index h1')?.getBoundingClientRect().toJSON(),
        overflow:Array.from(document.querySelectorAll('body *')).filter(e=>{const r=e.getBoundingClientRect(); const cs=getComputedStyle(e);return cs.position!=='fixed' && r.width && (r.right>innerWidth+2||r.left<-2) && cs.visibility!=='hidden' && cs.display!=='none' && !e.closest('[hidden]')}).slice(0,12).map(e=>e.tagName+'.'+String(e.className).slice(0,80))
      }));
      row[label]={bounds,contentWidth:metrics.cssContentSize?.width};
      assert.ok(bounds.scroll<=bounds.viewport+2, JSON.stringify(bounds));
    };
    await check('home rendered',async()=>{await page.locator('.feature h2').waitFor();assert.ok(await page.locator('.head .wordmark svg').isVisible())});
    await check('home horizontal overflow',()=>audit('home'));
    await check('quiet scrolling and native lazy layout',async()=>{
      const shelf=page.locator('.topic-shelf').last();
      await shelf.scrollIntoViewIfNeeded();
      assert.equal(await shelf.evaluate(e=>getComputedStyle(e).contentVisibility),'auto');
      assert.ok(await shelf.locator('a').first().isVisible());
      assert.equal(await page.locator('html').evaluate(e=>getComputedStyle(e).scrollBehavior),'auto');
      assert.equal(await page.locator('body').evaluate(e=>getComputedStyle(e).transitionDuration),'0s');
      assert.equal(await page.locator('.head .wordmark svg circle').count(),0);
      await page.evaluate(()=>scrollTo(0,0));
    });
    await check('mobile search tap target',async()=>{if(width<=680)assert.ok((await page.locator('#searchToggle').boundingBox()).width>=44)});
    await check('header controls do not overlap logo',async()=>{const b=row.home?.bounds; assert.ok(b&&b.logo.right<=b.tools.left+1,JSON.stringify(b))});
    await page.screenshot({path:'artifacts/'+width+'-home.png'});
    if(await page.locator('#menuToggle').isVisible()){
      await check('mobile menu opens and closes',async()=>{await page.locator('#menuToggle').click();assert.equal(await page.locator('#menuToggle').getAttribute('aria-expanded'),'true');await page.locator('#menuToggle').click();assert.equal(await page.locator('#menuToggle').getAttribute('aria-expanded'),'false')});
    }
    await check('display settings and dark mode',async()=>{await page.locator('#settingsToggle').click();assert.ok(await page.locator('#settings').isVisible());await page.locator('#theme').selectOption('dark');await audit('settings-dark');await page.screenshot({path:'artifacts/'+width+'-settings.png'});await page.locator('#settingsToggle').click()});
    await check('article layout',async()=>{await page.evaluate(()=>location.hash='article/fido');await page.locator('.article-top h1').waitFor();await audit('article');await page.screenshot({path:'artifacts/'+width+'-article.png'})});
    await check('archive layout',async()=>{await page.evaluate(()=>location.hash='category/すべて');await page.locator('.archive-index').waitFor();assert.equal(await page.locator('.archive-heading h1').textContent(),'ARCHIVE');await audit('archive');await page.screenshot({path:'artifacts/'+width+'-archive.png'})});
    await check('no uncaught browser errors',async()=>assert.deepEqual(errors,[]));
    report.push(row);
    await context.close();
  }
} finally {
  await browser.close();
  await fs.writeFile('artifacts/responsive-report.json',JSON.stringify(report,null,2));
}
const fail=report.flatMap(r=>r.checks.filter(c=>!c.pass).map(c=>({width:r.width,...c})));
console.log(JSON.stringify({widths,failures:fail},null,2));
if(fail.length)process.exitCode=1;
