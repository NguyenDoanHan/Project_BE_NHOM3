'use strict';
document.addEventListener('click', function (event) {
  if (event.target.closest('[data-menu]')) document.getElementById('sidebar')?.classList.toggle('open');
});
document.querySelectorAll('[data-confirm]').forEach(function (el) {
  el.addEventListener('click', function (event) {
    if (!window.confirm(el.getAttribute('data-confirm') || 'Bạn chắc chắn muốn thực hiện thao tác này?')) event.preventDefault();
  });
});


document.addEventListener('click', async function (event) {
  const button = event.target.closest('[data-copy]');
  if (!button) return;
  const value = button.getAttribute('data-copy') || '';
  try {
    await navigator.clipboard.writeText(value);
    const original = button.textContent;
    button.textContent = 'Đã sao chép';
    window.setTimeout(() => { button.textContent = original; }, 1600);
  } catch (error) {
    window.prompt('Sao chép nội dung này:', value);
  }
});

// Refresh unread counts without reloading the current page.
(()=>{const bell=document.querySelector('[data-notification-endpoint]');if(!bell)return;let busy=false;async function refresh(){if(busy||document.hidden)return;busy=true;try{const res=await fetch(bell.dataset.notificationEndpoint,{credentials:'same-origin',cache:'no-store'});if(!res.ok)return;const {count}=await res.json();if(!Number.isInteger(count)||count<0)return;document.querySelectorAll('[data-unread-total]').forEach(el=>el.textContent=count);document.querySelectorAll('[data-unread-count]').forEach(el=>{el.textContent=count;el.hidden=count===0;el.setAttribute('aria-label',count+' thông báo chưa đọc');});}catch(e){}finally{busy=false;}}setInterval(refresh,15000);document.addEventListener('visibilitychange',refresh);window.addEventListener('pageshow',refresh);})();
