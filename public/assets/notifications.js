(() => {
    const root=document.querySelector('[data-notifications-url]');
    if(!root) return;
    const feed=root.querySelector('[data-notification-feed]'),badge=root.querySelector('[data-notification-count]'),button=root.querySelector('button');
    let busy=false;
    const pages={};
    async function refresh() {
        if(busy||document.hidden) return;
        busy=true;
        try {
            const url=new URL(root.dataset.notificationsUrl,location.href);
            Object.entries(pages).forEach(([key,page])=>url.searchParams.set(key+'_page',page));
            const response=await fetch(url,{headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},cache:'no-store'});
            if(!response.ok||response.redirected) throw new Error();
            const data=await response.json();
            const scroll=feed.scrollTop;
            feed.innerHTML=data.html;feed.scrollTop=scroll;
            badge.textContent=data.count>99?'99+':data.count;
            badge.hidden=data.count===0;
            button.setAttribute('aria-label',`Thông báo: ${data.count} mục cần chú ý`);
        } catch(_) {
            feed.textContent='Chưa tải được thông báo. Đóng và mở lại chuông để thử lại.';
            badge.hidden=true;
        } finally {busy=false;}
    }
    root.addEventListener('show.bs.dropdown',refresh);
    feed.addEventListener('click',event=>{
        const pager=event.target.closest('[data-notification-page]');
        if(!pager||pager.disabled||busy) return;
        event.preventDefault();event.stopPropagation();
        pages[pager.dataset.notificationGroup]=pager.dataset.notificationPage;
        refresh();
    });
    document.addEventListener('visibilitychange',()=>{if(!document.hidden) refresh();});
    refresh();setInterval(refresh,60000);
})();
