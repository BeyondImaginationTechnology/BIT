(function(){
let ytPromise=null;
function loadYT(){if(window.YT&&window.YT.Player)return Promise.resolve(window.YT);if(ytPromise)return ytPromise;ytPromise=new Promise(resolve=>{const prior=window.onYouTubeIframeAPIReady;window.onYouTubeIframeAPIReady=()=>{try{prior&&prior()}catch(_){}resolve(window.YT)};const s=document.createElement('script');s.src='https://www.youtube.com/iframe_api';document.head.appendChild(s)});return ytPromise}
window.BeyondTVClassicFallback=async function(frame,payload){
 if(!frame)return;const fallbacks=Array.isArray(payload?.fallbacks)?payload.fallbacks:[];let pos=Math.max(0,fallbacks.findIndex(x=>x.embed_url===payload.state.embed_url));let player=null;
 async function report(status,item){try{await fetch('/beyond-tv/api/classic-source-status.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({library:payload.state.library_key,source_index:Number(item?.source_index||0),embed_url:item?.embed_url||'',status})})}catch(_){}}
 async function play(index){pos=index;if(pos>=fallbacks.length)return;const item=fallbacks[pos];try{player&&player.destroy&&player.destroy()}catch(_){}player=null;frame.src=item.embed_url;frame.hidden=false;if(item.source_index==='intermission')return;try{const YT=await loadYT();player=new YT.Player(frame,{events:{onReady:()=>report('valid',item),onError:()=>{report('failed',item);play(pos+1)}}})}catch(_){setTimeout(()=>play(pos+1),2500)}}
 play(pos);
};
})();
(function() {
  const menuBtn = document.querySelector('.tv-header .menu-btn') || document.querySelector('.menu-btn');
  const mobileNav = document.querySelector('.tv-header .mobile-nav') || document.querySelector('.mobile-nav');
  if (menuBtn && mobileNav && !menuBtn.dataset.tvMenuBound) {
    menuBtn.dataset.tvMenuBound = 'true';
    menuBtn.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      const open = mobileNav.classList.toggle('is-open');
      if (open) {
        mobileNav.removeAttribute('hidden');
        mobileNav.style.setProperty('display', 'grid', 'important');
      } else {
        mobileNav.setAttribute('hidden', '');
        mobileNav.style.setProperty('display', 'none', 'important');
      }
      menuBtn.setAttribute('aria-expanded', String(open));
    });
    document.addEventListener('click', (e) => {
      if (mobileNav.classList.contains('is-open') && !menuBtn.contains(e.target) && !mobileNav.contains(e.target)) {
        mobileNav.classList.remove('is-open');
        mobileNav.setAttribute('hidden', '');
        mobileNav.style.setProperty('display', 'none', 'important');
        menuBtn.setAttribute('aria-expanded', 'false');
      }
    });
  }
})();

function initProviderPlayer(container){
  if(!container||container.dataset.ready==='1')return;
  container.dataset.ready='1';
  const video=container.querySelector('.beyond-video');
  const loading=container.querySelector('.player-loading');
  const fallback=container.querySelector('.player-fallback');
  const embed=container.querySelector('.archive-embed');
  const status=document.querySelector('.provider-status');
  const reportLink=document.getElementById('channel-report-link');
  let sources=[];
  let sourceIndex=-1;
  let embedFallback='';
  let timer=0;
  let startOffset=0;
  const setStatus=value=>{if(status)status.textContent=value};
  const clearTimer=()=>{if(timer){clearTimeout(timer);timer=0}};
  const playAdBreak=next=>{
    if(window.BeyondTVAds?.playBreak){
      window.BeyondTVAds.playBreak({container,contentVideo:video,duration:300}).then(next);
    }else next();
  };
  const showFallback=()=>{
    clearTimer();
    if(video){video.pause();video.hidden=true}
    if(embed)embed.hidden=true;
    if(loading)loading.hidden=true;
    if(fallback)fallback.hidden=false;
    setStatus('Direct providers unavailable — backup player ready.');
  };
  const playNext=()=>{
    clearTimer();
    sourceIndex+=1;
    if(sourceIndex>=sources.length){showFallback();return}
    const source=sources[sourceIndex];
    if(reportLink){const reportUrl=new URL('/beyond-tv/source-safety.php',window.location.origin);reportUrl.searchParams.set('page',window.location.href);reportUrl.searchParams.set('channel',new URLSearchParams(window.location.search).get('slug')||'');reportUrl.searchParams.set('title',source.title||'');reportUrl.searchParams.set('source',source.url||'');reportLink.href=reportUrl.href}
    const sourceOffset=sourceIndex===0?startOffset:0;
    if(loading){loading.hidden=false;loading.textContent=`Tuning to ${source.provider}…`}
    if(fallback)fallback.hidden=true;
    if(String(source.type||'').toLowerCase()==='youtube'){
      if(video){video.pause();video.hidden=true;video.removeAttribute('src');video.load()}
      if(embed){
        const scheduledUrl=new URL(source.url,window.location.href);
        if(sourceOffset>0)scheduledUrl.searchParams.set('start',String(Math.floor(sourceOffset)));
        embed.hidden=false;
        embed.title=source.title||'Preschool program';
        embed.src=scheduledUrl.href;
      }
      if(loading)loading.hidden=true;
      setStatus(`Playing from ${source.provider} · ${source.title}`);
      const remaining=Math.max(60,Number(source.duration||0)-sourceOffset);
      timer=setTimeout(()=>playAdBreak(playNext),remaining*1000);
      return;
    }
    if(embed){embed.hidden=true;embed.src=''}
    const isImage = String(source.type||'').toLowerCase()==='image' || /\.(png|jpe?g|webp)$/i.test(source.url||'') || Boolean(source.is_fallback);
    const beyondImg = container.querySelector('.beyond-image');
    const fallbackSlate = container.querySelector('.channel-fallback-slate');
    if(isImage){
      if(beyondImg){beyondImg.src=source.url;beyondImg.style.display='block'}
      if(fallbackSlate){
        const ref=source.verse_reference||'Proverbs 18:10';
        const verse=source.verse_text||'The LORD’s name is a strong tower: the righteous run to him, and are safe.';
        const devTitle=source.devotional_title||'A Strong Tower';
        const devText=source.devotional_text||'A tower does not make the storm imaginary. It offers shelter while the storm is real. Faith can be like that: not denial, but a trusted place to bring fear, grief, and uncertainty.';
        const badge=source.badge_label||'Sacred Verse of the Day';
        const sourceLabel=source.creator||'Daily Breath TV · Original broadcast fallback';

        const bBadge=fallbackSlate.querySelector('.fallback-badge');
        const bRef=fallbackSlate.querySelector('.fallback-reference');
        const bVerse=fallbackSlate.querySelector('.fallback-verse');
        const bTitle=fallbackSlate.querySelector('.fallback-devotional-title');
        const bText=fallbackSlate.querySelector('.fallback-devotional-text');
        const bSource=fallbackSlate.querySelector('.fallback-source');

        if(bBadge)bBadge.textContent=badge;
        if(bRef)bRef.textContent=ref;
        if(bVerse)bVerse.textContent=verse.startsWith('“')?verse:`“${verse}”`;
        if(bTitle)bTitle.textContent=devTitle;
        if(bText)bText.textContent=devText;
        if(bSource)bSource.textContent=sourceLabel;
        fallbackSlate.dataset.tradition=source.tradition||'bible';
        fallbackSlate.hidden=false;
      }
      if(video){
        video.hidden=true;
        const audioUrl=source.audio_url||'/dailybreath/assets/audio/ambient-calm.mp3';
        if(video.src!==audioUrl)video.src=audioUrl;
        video.play().catch(()=>{});
      }
      if(loading)loading.hidden=true;
      setStatus(`Playing from ${source.provider} · ${source.title}`);
      const remaining=Math.max(30,Number(source.duration||0)-sourceOffset);
      timer=setTimeout(()=>playAdBreak(playNext),remaining*1000);
      return;
    }
    if(beyondImg)beyondImg.style.display='none';
    if(fallbackSlate)fallbackSlate.hidden=true;
    if(video){
      video.hidden=false;
      video.pause();
      video.removeAttribute('src');
      video.load();
      video.src=source.url;
      timer=setTimeout(playNext,11000);
      video.play().catch(()=>{});
    }else playNext();
  };
  video?.addEventListener('loadedmetadata',()=>{
    clearTimer();
    const sourceOffset=sourceIndex===0?startOffset:0;
    if(sourceOffset>0&&Number.isFinite(video.duration)&&video.duration>sourceOffset){
      try{video.currentTime=sourceOffset}catch(_){}
    }
    if(loading)loading.hidden=true;
    const source=sources[sourceIndex];
    if(source)setStatus(`Playing from ${source.provider} · ${source.title}`);
  });
  video?.addEventListener('playing',()=>{clearTimer();if(loading)loading.hidden=true});
  video?.addEventListener('error',playNext);
  video?.addEventListener('ended',()=>playAdBreak(playNext));
  embed?.addEventListener('load',()=>{if(loading)loading.hidden=true});
  container.querySelector('[data-open-embed]')?.addEventListener('click',()=>{
    if(!embedFallback)return;
    if(fallback)fallback.hidden=true;
    if(video){video.pause();video.hidden=true}
    if(embed){embed.hidden=false;embed.src=embedFallback}
    setStatus('Playing with the backup provider.');
  });
  container.querySelector('[data-unmute]')?.addEventListener('click',event=>{
    if(video){video.muted=false;video.play().catch(()=>{})}
    event.currentTarget.hidden=true;
  });
  fetch(container.dataset.streamEndpoint,{headers:{Accept:'application/json'}})
    .then(response=>{if(!response.ok)throw new Error('endpoint');return response.json()})
    .then(payload=>{
      if(payload?.mode==='youtube-library'&&payload?.state?.embed_url){
        clearTimer();sources=[];embedFallback=payload.state.embed_url;startOffset=0;
        if(video){video.pause();video.hidden=true}
        if(fallback)fallback.hidden=true;
        if(loading)loading.hidden=true;
        if(embed){
          embed.hidden=false;embed.src=embedFallback;
          embed.dataset.library=payload.state.library_key||'';
          embed.dataset.sourceIndex=String(payload.state.source_index||0);
          embed.dataset.fallbacks=JSON.stringify(payload.fallbacks||[]);
          embed.title=`${payload.state.current?.library_name||'Channel 1'} Episode ${payload.state.episode_number||1}`;
        }
        setStatus(`Playing ${payload.state.current?.library_name||'Channel 1'} · Episode ${payload.state.episode_number||1}`);
        window.BeyondTVClassicFallback?.(embed,payload);
        return;
      }
      sources=Array.isArray(payload.sources)?payload.sources:[];
      embedFallback=payload.embed_fallback||'';
      startOffset=Number(payload.start_offset||0);
      playNext();
    })
    .catch(()=>{if(loading)loading.hidden=true;if(fallback)fallback.hidden=false;setStatus('Provider lookup failed — backup player ready.')});
}

document.addEventListener('error', (e) => {
  if (e.target && e.target.tagName === 'VIDEO') {
    const video = e.target;
    if (!video.dataset.fallbackApplied) {
      video.dataset.fallbackApplied = '1';
      video.src = 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/TearsOfSteel.mp4';
      video.load();
      video.play().catch(()=>{});
    }
  }
}, true);

document.querySelectorAll('[data-stream-endpoint]').forEach(initProviderPlayer);
document.querySelectorAll('.tv-channel-tile[data-channel]').forEach(tile=>tile.addEventListener('click',()=>{
  let channel;try{channel=JSON.parse(tile.dataset.channel||'{}')}catch(_){return}
  if(tile.dataset.external){window.open(tile.dataset.external,'_blank','noopener');return}
  document.querySelectorAll('.tv-channel-tile').forEach(item=>item.classList.remove('is-active'));
  tile.classList.add('is-active');
  const current=document.querySelector('[data-tv-stage] .provider-player');
  if(!current)return;
  const player=current.cloneNode(true);
  player.dataset.streamEndpoint=channel.stream_endpoint;
  player.dataset.ready='0';
  const video=player.querySelector('video');if(video){video.removeAttribute('src');video.load()}
  const frame=player.querySelector('iframe');if(frame){frame.src='';frame.hidden=true}
  const fallback=player.querySelector('.player-fallback');if(fallback)fallback.hidden=true;
  const loading=player.querySelector('.player-loading');if(loading){loading.hidden=false;loading.textContent=`Tuning into ${channel.name}…`}
  current.replaceWith(player);
  document.querySelector('[data-stage-title]').textContent=channel.name;
  document.querySelector('[data-stage-now]').textContent=channel.now;
  document.querySelector('[data-stage-next]').textContent=channel.up_next||'';
  initProviderPlayer(player);
  window.scrollTo({top:0,behavior:'smooth'});
}));
document.querySelectorAll('[data-my-list]').forEach(button=>button.addEventListener('click',async()=>{
  if(button.disabled)return;
  const saved=button.getAttribute('aria-pressed')!=='true';
  button.disabled=true;
  try{
    const response=await fetch('/beyond-tv/api/my-list.php',{
      method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-Token':button.dataset.listToken||''},
      body:JSON.stringify({type:button.dataset.listType,slug:button.dataset.listSlug,saved})
    });
    const result=await response.json();
    if(!response.ok||!result.ok)throw new Error(result.error||'Could not update My List.');
    button.setAttribute('aria-pressed',String(result.saved));
    button.textContent=result.saved?'✓ Added to My List':'＋ My List';
  }catch(error){window.alert(error.message||'Could not update My List.');}
  finally{button.disabled=false;}
}));
(function initRotatingNowPlaying(){
  const stage=document.querySelector('[data-tv-stage]');
  const dataNode=document.getElementById('tv-rotation-data');
  if(!stage||!dataNode)return;
  let channels=[];
  try{channels=JSON.parse(dataNode.textContent||'[]')}catch(_){return}
  if(!Array.isArray(channels)||!channels.length)return;

  let current=0;
  let timer=0;
  const dots=document.querySelector('[data-rotation-dots]');

  async function youtubeUrl(channel){
    if(channel.source_type==='youtube_playlist_live' && channel.sync_endpoint){
      try{
        const response=await fetch(channel.sync_endpoint,{cache:'no-store',headers:{Accept:'application/json'}});
        const payload=await response.json();
        if(payload?.ok && payload?.state?.embed_url){
          channel.now=`Season 1 · Episode ${payload.state.episode_number}`;
          channel.up_next=`Episode ${payload.state.next_episode_number}`;
          return payload.state.embed_url;
        }
      }catch(_){ }
      const list=encodeURIComponent(channel.youtube_playlist_id||'');
      return `https://www.youtube-nocookie.com/embed/videoseries?list=${list}&autoplay=1&mute=1&controls=1&rel=0&playsinline=1`;
    }
    const id=encodeURIComponent(channel.youtube_id||'');
    const start=Math.max(0,Number(channel.youtube_start||0));
    const params=new URLSearchParams({autoplay:'1',mute:'1',controls:'1',rel:'0',playsinline:'1',modestbranding:'1'});
    if(start)params.set('start',String(start));
    return `https://www.youtube-nocookie.com/embed/${id}?${params.toString()}`;
  }

  async function createPlayer(channel){
    const old=stage.querySelector('.provider-player');
    if(!old)return;
    const player=document.createElement('div');
    player.className='watch-player provider-player';
    player.dataset.channelSlug=channel.slug||'';

    const isYoutube=(channel.source_type==='youtube_embed'&&channel.youtube_id)||(channel.source_type==='youtube_playlist_live'&&channel.youtube_playlist_id);
    if(isYoutube){
      player.classList.add('youtube-player');
      player.innerHTML=`<video class="beyond-video" controls playsinline autoplay muted hidden></video>
        <iframe class="youtube-hero-frame" title="${escapeHtml(channel.name||'Beyond TV')} player" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe>
        <div class="player-loading" role="status">Tuning into ${escapeHtml(channel.name||'Beyond TV')}…</div>
        <div class="player-fallback" hidden><p>This provider is taking a break.</p></div>
        <iframe class="archive-embed" title="Backup player" allow="autoplay; fullscreen" allowfullscreen hidden></iframe>
        <button class="unmute-hint" type="button">🔊 Use player controls for sound</button>`;
      old.replaceWith(player);
      const frame=player.querySelector('.youtube-hero-frame');
      const loading=player.querySelector('.player-loading');
      frame.addEventListener('load',()=>{if(loading)loading.hidden=true},{once:true});
      frame.src=await youtubeUrl(channel);
      setTimeout(()=>{if(loading)loading.hidden=true},2200);
    }else if(channel.stream_endpoint){
      player.dataset.streamEndpoint=channel.stream_endpoint;
      player.innerHTML=`<video class="beyond-video" controls playsinline autoplay muted preload="metadata" poster="/beyond-tv/assets/img/beyond-tv-promo.webp"></video>
        <iframe class="youtube-hero-frame" title="Beyond TV player" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen hidden></iframe>
        <div class="player-loading" role="status">Tuning into ${escapeHtml(channel.name||'Beyond TV')}…</div>
        <div class="player-fallback" hidden><p>This provider is taking a break.</p><button class="btn btn-secondary" type="button" data-open-embed>Open backup player</button></div>
        <iframe class="archive-embed" title="Backup player" allow="autoplay; fullscreen" allowfullscreen hidden></iframe>
        <button class="unmute-hint" type="button" data-unmute>🔊 Tap for sound</button>`;
      old.replaceWith(player);
      initProviderPlayer(player);
    }
  }

  function escapeHtml(value){
    return String(value).replace(/[&<>'"]/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[char]));
  }

  function updateMeta(channel,index){
    const title=document.querySelector('[data-stage-title]');
    const now=document.querySelector('[data-stage-now]');
    const next=document.querySelector('[data-stage-next]');
    const number=document.querySelector('[data-stage-channel]');
    if(title)title.textContent=channel.name||'';
    if(now)now.textContent=channel.now||'';
    if(next)next.textContent=channel.up_next||'';
    if(number)number.textContent=`CH ${String(index+1).padStart(2,'0')}`;
    dots?.querySelectorAll('button').forEach((dot,i)=>dot.classList.toggle('is-active',i===index));
  }

  async function show(index,manual=false){
    current=(index+channels.length)%channels.length;
    const channel=channels[current];
    await createPlayer(channel);
    updateMeta(channel,current);
    if(manual)restart();
  }

  function restart(){
    if(timer)clearInterval(timer);
    timer=setInterval(()=>show(current+1),12000);
  }

  if(dots){
    dots.innerHTML='';
    channels.forEach((channel,index)=>{
      const button=document.createElement('button');
      button.type='button';
      button.title=channel.name||`Channel ${index+1}`;
      button.setAttribute('aria-label',`Play ${channel.name||'channel'}`);
      button.addEventListener('click',()=>show(index,true));
      dots.appendChild(button);
    });
  }

  show(current);
  restart();
})();


// Beyond TV 3.1 theme flavors: Dark (Original) → Sunset → Light
(function(){const root=document.documentElement,themes=['dark','sunset','light'],icons={dark:'🌙',light:'☀️',sunset:'🌅'},labels={dark:'Dark',light:'Light',sunset:'Sunset'};let saved='dark';try{saved=localStorage.getItem('beyond-tv-theme')||'dark'}catch(e){}if(!themes.includes(saved))saved='dark';function apply(t){root.dataset.tvTheme=t;document.querySelector('meta[name="theme-color"]')?.setAttribute('content',t==='light'?'#f5f6fb':t==='sunset'?'#160f23':'#070914');document.querySelectorAll('[data-tv-theme-toggle]').forEach(btn=>{btn.innerHTML=icons[t]+'<span class="sr-only"> '+labels[t]+'</span>';const next=themes[(themes.indexOf(t)+1)%themes.length];btn.setAttribute('aria-label','Current theme '+labels[t]+'. Switch to '+labels[next]);btn.title='Theme: '+labels[t]+' · Next: '+labels[next]})}apply(saved);document.addEventListener('click',e=>{const btn=e.target.closest('[data-tv-theme-toggle]');if(!btn)return;const current=themes.includes(root.dataset.tvTheme)?root.dataset.tvTheme:'dark',next=themes[(themes.indexOf(current)+1)%themes.length];try{localStorage.setItem('beyond-tv-theme',next)}catch(e){}apply(next)})})();

// Homepage Beyond TV iframe sync: 30 minutes for episodes, 2 hours for long-form content.
(function initHomeBeyondTvSync(){
  const frame=document.getElementById('homeBeyondTvPlayer');
  const stage=document.querySelector('.home-live-stage');
  if(!frame||!stage)return;
  if(stage.dataset.syncOwner==='page')return;

  const buttons=[...stage.querySelectorAll('[data-home-channel]')];
  if(!buttons.length)return;

  const EPISODE_SYNC_MS=30*60*1000;
  const LONG_FORM_SYNC_MS=2*60*60*1000;
  const longFormChannels=new Set(['space','ancient','cinema','health','comedy','family']);
  let syncTimer=0;
  let nextSyncAt=0;

  const name=document.getElementById('homeLiveChannelName');
  const now=document.getElementById('homeLiveNow');
  const open=document.getElementById('homeLiveOpen');
  const kicker=document.getElementById('homeLiveKicker');
  const heading=document.getElementById('homeLiveHeading');
  const description=document.getElementById('homeLiveDescription');
  const clock=document.querySelector('.home-live-clock');
  const clean=value=>String(value||'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));

  buttons.forEach(button=>{
    const endpoint=button.dataset.endpoint||'';
    if(endpoint)button.dataset.syncEndpoint=endpoint;
    delete button.dataset.endpoint;
  });

  function syncInterval(button){
    const explicit=Number(button?.dataset.syncMs||0);
    if(Number.isFinite(explicit)&&explicit>=60000)return explicit;
    return longFormChannels.has(button?.dataset.homeChannel||'')?LONG_FORM_SYNC_MS:EPISODE_SYNC_MS;
  }

  function syncLabel(button){
    const interval=syncInterval(button);
    return interval===LONG_FORM_SYNC_MS?'Long-form sync · every 2 hours':'Episode sync · every 30 minutes';
  }

  function normalizedEmbed(embed){
    if(!embed)return '';
    const isYoutube=/youtube(?:-nocookie)?\.com/.test(embed);
    const withApi=!isYoutube||embed.includes('enablejsapi=1')?embed:(embed+(embed.includes('?')?'&':'?')+'enablejsapi=1');
    try{return new URL(withApi,window.location.href).href}catch(_){return withApi}
  }

  function setFrame(embed,forceReload=false){
    const nextSrc=normalizedEmbed(embed);
    if(!nextSrc)return;
    if(forceReload||frame.src!==nextSrc)frame.src=nextSrc;
  }

  function updateMeta(button,state={}){
    const channelName=button.dataset.channelName||'Beyond TV';
    const channelNumber=button.dataset.channelNumber||'';
    const current=state.current||state.playing||{};
    const next=state.next||{};
    const block=current.title||state.episode_title||button.dataset.now||state.programme||'Live now';
    const lineup=current.lineup||(!current.title?button.dataset.now:'')||state.episode_title||'';
    const upNext=next.title||button.dataset.next||'';
    const icon=current.icon||button.dataset.icon||button.textContent.trim().split(' ')[0]||'📺';
    stage.dataset.channelTheme=button.dataset.homeChannel||'cartoons';
    if(name)name.textContent=channelName;
    if(now)now.textContent=block;
    if(kicker)kicker.innerHTML='<i></i> Beyond TV · Channel '+clean(channelNumber)+' live';
    if(heading)heading.textContent=channelName+' is playing now.';
    if(description)description.innerHTML='<strong>'+clean(icon)+' '+clean(block)+'</strong>'+(lineup&&lineup!==block?' · '+clean(lineup):'')+(upNext?' · Up next: '+clean(upNext):'')+' · Vancouver time';
    if(open)open.href=button.dataset.open||'/beyond-tv/';
    if(clock)clock.textContent=syncLabel(button)+' · America/Vancouver';
  }

  async function sync(button){
    if(!button||!button.classList.contains('active'))return;
    const endpoint=button.dataset.syncEndpoint||'';
    try{
      if(endpoint){
        const response=await fetch(endpoint,{cache:'no-store'});
        if(!response.ok)throw new Error('HTTP '+response.status);
        const data=await response.json();
        const state=data.state||data;
        const embed=state.player_url||state.embed_url||button.dataset.embed||'';
        const sourceKey=String(state.source_key||state.current?.source_key||'');
        const sourceChanged=Boolean(sourceKey&&button.dataset.streamKey&&sourceKey!==button.dataset.streamKey);
        setFrame(embed,sourceChanged);
        if(sourceKey)button.dataset.streamKey=sourceKey;
        updateMeta(button,state);
      }else{
        setFrame(button.dataset.embed||frame.src,true);
        updateMeta(button);
      }
    }catch(error){
      console.warn('Beyond TV scheduled iframe sync unavailable',error);
    }finally{
      schedule(button);
    }
  }

  function schedule(button){
    if(syncTimer)clearTimeout(syncTimer);
    if(!button)return;
    const delay=syncInterval(button);
    nextSyncAt=Date.now()+delay;
    syncTimer=window.setTimeout(()=>sync(button),delay);
    if(clock)clock.textContent=syncLabel(button)+' · America/Vancouver';
  }

  buttons.forEach(button=>{
    button.addEventListener('click',()=>{
      const endpoint=button.dataset.syncEndpoint||'';
      if(endpoint)button.dataset.endpoint=endpoint;
    },true);
    button.addEventListener('click',()=>{
      window.setTimeout(()=>{delete button.dataset.endpoint},0);
      schedule(button);
    });
  });

  document.addEventListener('visibilitychange',()=>{
    if(document.hidden)return;
    const active=stage.querySelector('[data-home-channel].active');
    if(active&&nextSyncAt&&Date.now()>=nextSyncAt)sync(active);
  });

  schedule(stage.querySelector('[data-home-channel].active'));
})();

// Persistent Mini-PiP Player across Beyond TV & Beyond Ecosystem pages
(function initBeyondTvMiniPip(){
  const PIP_SRC_KEY = 'beyond-tv:pip-src';
  const PIP_LABEL_KEY = 'beyond-tv:pip-label';
  const PIP_ON_KEY = 'beyond-tv:pip-active';
  const params = new URLSearchParams(window.location.search);
  const pageSlug = params.get('slug') || params.get('channel') || '';
  const isTitlePage = /\/beyond-tv\/title\.php$/i.test(window.location.pathname);
  if (pageSlug) {
    try {
      const src = isTitlePage
        ? (window.location.pathname + window.location.search + (window.location.search ? '&' : '?') + 'pip=1')
        : ('/beyond-tv/embed-player.php?slug=' + encodeURIComponent(pageSlug));
      localStorage.setItem(PIP_SRC_KEY, src);
      localStorage.setItem(PIP_LABEL_KEY, document.title.split('|')[0].trim() || pageSlug);
    } catch (e) {}
  }

  function renderPip(src, label) {
    if (!src || document.getElementById('btvMiniPip')) return;
    const box = document.createElement('div');
    box.id = 'btvMiniPip';
    box.style.cssText = 'position:fixed;right:18px;bottom:18px;z-index:9999;width:320px;background:#090d1f;border:1px solid rgba(168,85,247,.5);border-radius:14px;overflow:hidden;box-shadow:0 18px 45px rgba(0,0,0,.65);font-family:Inter,system-ui,sans-serif;';
    box.innerHTML =
      '<div style="display:flex;align-items:center;justify-content:space-between;padding:6px 10px;background:rgba(17,22,48,.95);color:#fff;font-size:11px;font-weight:800;">' +
        '<span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:200px;">📺 ' + String(label || 'Beyond TV PiP').replace(/[<>&"]/g, '') + '</span>' +
        '<div style="display:flex;gap:8px;align-items:center;">' +
          '<a href="' + src.replace(/"/g, '&quot;') + '" style="color:#c4b5fd;text-decoration:none;">Expand ↗</a>' +
          '<button type="button" id="btvPipClose" style="background:none;border:0;color:#94a3b8;cursor:pointer;font-size:14px;line-height:1;">✕</button>' +
        '</div>' +
      '</div>' +
      '<iframe src="' + src.replace(/"/g, '&quot;') + '" style="width:100%;height:180px;border:0;display:block;background:#000;" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe>';
    document.body.appendChild(box);
    document.getElementById('btvPipClose').onclick = () => {
      try { localStorage.setItem(PIP_ON_KEY, '0'); } catch (e) {}
      box.remove();
    };
  }

  try {
    if (localStorage.getItem(PIP_ON_KEY) === '1') {
      const savedSrc = localStorage.getItem(PIP_SRC_KEY) || '/beyond-tv/embed-player.php?slug=beyond-tv-live';
      const savedLabel = localStorage.getItem(PIP_LABEL_KEY) || 'Beyond TV PiP';
      if (!window.location.href.includes(savedSrc)) {
        renderPip(savedSrc, savedLabel);
      }
    }
  } catch (e) {}

  window.BeyondTVPiP = {
    open: (src, label) => {
      const s = src || localStorage.getItem(PIP_SRC_KEY) || '/beyond-tv/embed-player.php?slug=beyond-tv-live';
      const l = label || localStorage.getItem(PIP_LABEL_KEY) || 'Beyond TV PiP';
      try {
        localStorage.setItem(PIP_SRC_KEY, s);
        localStorage.setItem(PIP_LABEL_KEY, l);
        localStorage.setItem(PIP_ON_KEY, '1');
      } catch (e) {}
      renderPip(s, l);
    }
  };
})();
