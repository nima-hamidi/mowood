(function($){
'use strict';

/* ═══════════════════════════════════════
   ۱. Global Utilities (NV)
   ═══════════════════════════════════════ */
const NV={
  ajax:function(action,data,cb,errCb){
    $.post(NovelAjax.url,$.extend({action:action,nonce:NovelAjax.nonce},data))
    .done(function(r){
      if(r.success){if(cb)cb(r.data)}
      else{NV.toast(r.data&&r.data.msg?r.data.msg:NovelAjax.strings.error,'error');if(errCb)errCb(r.data)}
    }).fail(function(){NV.toast(NovelAjax.strings.error,'error')});
  },
  toast:function(msg,type){
    type=type||'success';
    var cls='nv-toast nv-toast-'+(type==='error'?'error':type==='info'?'info':'success');
    var $t=$('<div>',{class:cls,text:msg}).appendTo('body');
    setTimeout(function(){$t.remove()},3200);
  },
  modal:{
    open:function(sel){$(sel).addClass('open');$('body').css('overflow','hidden')},
    close:function(sel){$(sel).removeClass('open');$('body').css('overflow','')}
  },
  toPersian:function(n){return String(n).replace(/\d/g,function(d){return'۰۱۲۳۴۵۶۷۸۹'[d]})},
  formatNumber:function(n){return NV.toPersian(Number(n).toLocaleString('en'))},
  debounce:function(fn,w){var t;return function(){var a=arguments,c=this;clearTimeout(t);t=setTimeout(function(){fn.apply(c,a)},w)}},
  copyToClipboard:function(txt){
    if(navigator.clipboard){navigator.clipboard.writeText(txt).then(function(){NV.toast(NovelAjax.strings.copied)})}
    else{var ta=document.createElement('textarea');ta.value=txt;document.body.appendChild(ta);ta.select();document.execCommand('copy');document.body.removeChild(ta);NV.toast(NovelAjax.strings.copied)}
  },
  requireLogin:function(){
    if(!NovelAjax.isLoggedIn){NV.toast(NovelAjax.strings.login_required,'error');return false}return true;
  },
  smoothScroll:function(sel){
    var el=$(sel)[0];if(!el)return;
    el.scrollIntoView({behavior:'smooth',block:'center'});
    $(el).addClass('nv-highlight');setTimeout(function(){$(el).removeClass('nv-highlight')},1200);
  }
};
window.NV=NV;

/* ═══════════════════════════════════════
   ۲. Header
   ═══════════════════════════════════════ */
(function(){
  var $h=$('.nv-header');if(!$h.length)return;
  var last=0;
  $(window).on('scroll',NV.debounce(function(){
    var cur=$(this).scrollTop();
    if(cur>100)$h.toggleClass('hidden',cur>last);
    else $h.removeClass('hidden');
    last=cur;
  },50));

  // Mobile menu
  var $menu=$('#nv-mobile-menu'),$ov=$('#nv-mobile-overlay');
  $('#nv-menu-toggle').on('click',function(){$menu.addClass('open');$ov.addClass('open')});
  $('#nv-mobile-close,#nv-mobile-overlay').on('click',function(){$menu.removeClass('open');$ov.removeClass('open')});
  // Swipe close
  var sx=0;
  $menu.on('touchstart',function(e){sx=e.originalEvent.touches[0].clientX});
  $menu.on('touchend',function(e){var ex=e.originalEvent.changedTouches[0].clientX;if(ex-sx>80){$menu.removeClass('open');$ov.removeClass('open')}});

  // Dark mode
  var theme=localStorage.getItem('novel_theme')||'light';
  $('html').attr('data-theme',theme);
  $('#nv-dark-toggle').on('click',function(){
    theme=theme==='dark'?'light':'dark';
    $('html').attr('data-theme',theme);
    localStorage.setItem('novel_theme',theme);
    document.cookie='novel_theme='+theme+';path=/;max-age=31536000';
  });

  // Profile dropdown
  var $pd=$('.nv-profile-dropdown');
  $('#nv-profile-toggle').on('click',function(e){e.stopPropagation();$pd.toggleClass('open');$('.nv-notif-dropdown').removeClass('open')});

  // Notification dropdown
  var $nd=$('.nv-notif-dropdown'),ndLoaded=false;
  $('#nv-notif-toggle').on('click',function(e){
    e.stopPropagation();$nd.toggleClass('open');$pd.removeClass('open');
    if(!ndLoaded&&$nd.hasClass('open')){
      $nd.html('<div class="nv-loading"></div>');
      NV.ajax('novel_get_notifications',{limit:10},function(d){$nd.html(d.html);ndLoaded=true});
    }
  });
  $(document).on('click',function(){$pd.removeClass('open');$nd.removeClass('open')});
  $pd.add($nd).on('click',function(e){e.stopPropagation()});
})();

/* ═══════════════════════════════════════
   ۳. Search
   ═══════════════════════════════════════ */
(function(){
  var $wrap=$('.nv-search-expanded'),$inp=$('#nv-search-input'),$res=$('.nv-search-results');
  if(!$inp.length)return;

  $('.nv-search-toggle').on('click',function(){$wrap.toggleClass('hidden');if(!$wrap.hasClass('hidden'))$inp.focus()});

  $inp.on('input',NV.debounce(function(){
    var q=$(this).val().trim();
    if(q.length<2){$res.removeClass('open').empty();return}
    NV.ajax('novel_live_search',{q:q},function(d){
      if(d.html){$res.html(d.html).addClass('open')}else{$res.removeClass('open').empty()}
    });
  },300));

  $(document).on('keydown',function(e){if(e.key==='Escape'){$res.removeClass('open');$wrap.addClass('hidden')}});
  $(document).on('click',function(e){if(!$(e.target).closest('.nv-search-expanded,.nv-search-toggle').length){$res.removeClass('open');$wrap.addClass('hidden')}});
})();

/* ═══════════════════════════════════════
   ۴. Comments
   ═══════════════════════════════════════ */
(function(){
  var $c=$('.nv-comments');if(!$c.length)return;
  var pid=$c.data('post-id');

  // Vote
  $c.on('click','.nv-comment-vote-btn',function(){
    if(!NV.requireLogin())return;
    var $b=$(this),cid=$b.closest('.nv-comment-item').data('comment-id'),vt=$b.data('vote');
    NV.ajax('novel_comment_vote',{comment_id:cid,vote_type:vt},function(d){
      var $p=$b.closest('.nv-comment-actions');
      $p.find('.nv-comment-vote-btn').removeClass('active');
      if(d.active)$b.addClass('active');
      $p.find('[data-vote="like"] .vc').text(NV.toPersian(d.likes));
      $p.find('[data-vote="dislike"] .vc').text(NV.toPersian(d.dislikes));
      $b.addClass('nv-pulse');setTimeout(function(){$b.removeClass('nv-pulse')},300);
    });
  });

  // Reactions
  $c.on('click','.nv-reaction-btn',function(){
    if(!NV.requireLogin())return;
    var $b=$(this),cid=$b.closest('.nv-comment-item').data('comment-id'),r=$b.data('reaction');
    NV.ajax('novel_comment_reaction',{comment_id:cid,reaction:r},function(d){
      $b.closest('.nv-reactions').find('.nv-reaction-btn').removeClass('active');
      if(d.active)$b.addClass('active');
      $b.find('.nv-reaction-count').text(d.count?NV.toPersian(d.count):'');
    });
  });

  // Sort
  $c.on('click','.nv-comment-sort .nv-btn',function(){
    var $b=$(this),sort=$b.data('sort');
    $b.siblings().removeClass('active');$b.addClass('active');
    var $list=$('#nv-comments-list');
    $list.html('<div class="nv-loading"></div>');
    NV.ajax('novel_get_comments',{post_id:pid,sort:sort,page:1},function(d){$list.html(d.html)});
  });

  // Load replies
  $c.on('click','.nv-replies-toggle',function(){
    var $b=$(this),cid=$b.data('comment-id'),$rp=$('#replies-'+cid);
    if($rp.children().length){$rp.slideToggle(200);return}
    $rp.html('<div class="nv-loading"></div>').slideDown(200);
    NV.ajax('novel_get_replies',{comment_id:cid},function(d){$rp.html(d.html)});
  });

  // Reply form
  $c.on('click','.nv-reply-btn',function(){
    if(!NV.requireLogin())return;
    var $ci=$(this).closest('.nv-comment-item'),cid=$ci.data('comment-id');
    var name=$ci.find('.nv-comment-name').first().text().trim();
    $('.nv-inline-reply-form').remove();
    var frm='<div class="nv-inline-reply-form" style="margin-top:8px"><textarea class="nv-textarea nv-input" rows="3" placeholder="پاسخ به '+name+'...">@'+name+' </textarea><div class="nv-flex" style="margin-top:8px;gap:8px"><label class="nv-checkbox"><input type="checkbox" name="is_spoiler"> اسپویلر</label><button class="nv-btn nv-btn-primary nv-btn-sm nv-submit-reply" data-parent="'+cid+'">ارسال</button><button class="nv-btn nv-btn-ghost nv-btn-sm nv-cancel-reply">لغو</button></div></div>';
    $ci.append(frm);
    $ci.find('.nv-inline-reply-form textarea').focus();
  });
  $c.on('click','.nv-cancel-reply',function(){$(this).closest('.nv-inline-reply-form').remove()});
  $c.on('click','.nv-submit-reply',function(){
    var $f=$(this).closest('.nv-inline-reply-form'),content=$f.find('textarea').val().trim(),
        spoiler=$f.find('[name=is_spoiler]').is(':checked')?1:0,parentId=$(this).data('parent');
    if(!content)return;
    NV.ajax('novel_submit_comment',{post_id:pid,parent_id:parentId,content:content,is_spoiler:spoiler},function(d){
      $f.remove();
      var $rp=$('#replies-'+parentId);
      $rp.prepend(d.html).slideDown(200);
      NV.toast('پاسخ ثبت شد');
    });
  });

  // Spoiler
  $c.on('click','.nv-spoiler-blur:not(.revealed)',function(){
    var $s=$(this);
    if(confirm(NovelAjax.strings.spoiler_warning+'\nمی‌خواهید ببینید؟')){$s.addClass('revealed')}
  });

  // Edit
  $c.on('click','.nv-comment-edit-btn',function(){
    var $ci=$(this).closest('.nv-comment-item'),$body=$ci.find('.nv-comment-body').first();
    var orig=$body.text().trim();
    $body.data('orig',orig).html('<textarea class="nv-textarea nv-input nv-edit-ta" rows="3">'+orig+'</textarea><div class="nv-flex" style="margin-top:8px;gap:8px"><button class="nv-btn nv-btn-primary nv-btn-sm nv-save-edit">ذخیره</button><button class="nv-btn nv-btn-ghost nv-btn-sm nv-cancel-edit">لغو</button></div>');
  });
  $c.on('click','.nv-cancel-edit',function(){
    var $body=$(this).closest('.nv-comment-body');$body.text($body.data('orig'));
  });
  $c.on('click','.nv-save-edit',function(){
    var $body=$(this).closest('.nv-comment-body'),cid=$body.closest('.nv-comment-item').data('comment-id'),
        content=$body.find('.nv-edit-ta').val().trim();
    if(!content)return;
    NV.ajax('novel_edit_comment',{comment_id:cid,content:content},function(d){
      $body.html(d.html||content);NV.toast('ویرایش شد');
    });
  });

  // Report
  $c.on('click','.nv-comment-report-btn',function(){
    if(!NV.requireLogin())return;
    var cid=$(this).closest('.nv-comment-item').data('comment-id');
    var reasons=['محتوای نامناسب','اسپویلر بدون برچسب','توهین','اسپم','سایر'];
    var opts='';reasons.forEach(function(r,i){opts+='<label class="nv-radio" style="margin-bottom:8px"><input type="radio" name="report_reason" value="'+r+'"'+(i===0?' checked':'')+'>'+r+'</label>'});
    var h='<div class="nv-modal-overlay open" id="nv-report-modal"><div class="nv-modal"><div class="nv-modal-header"><h3>گزارش دیدگاه</h3><button class="nv-modal-close" onclick="NV.modal.close(\'#nv-report-modal\');$(\'#nv-report-modal\').remove()">✕</button></div><div>'+opts+'<textarea class="nv-textarea nv-input" placeholder="توضیحات (اختیاری)" id="report-desc" rows="2" style="margin-top:8px"></textarea></div><button class="nv-btn nv-btn-danger nv-btn-full" style="margin-top:12px" id="nv-report-submit" data-cid="'+cid+'">ارسال گزارش</button></div></div>';
    $('body').append(h);
  });
  $(document).on('click','#nv-report-submit',function(){
    var cid=$(this).data('cid'),reason=$('[name=report_reason]:checked').val(),desc=$('#report-desc').val();
    NV.ajax('novel_report_content',{type:'comment',id:cid,reason:reason,description:desc},function(){
      NV.modal.close('#nv-report-modal');$('#nv-report-modal').remove();NV.toast('گزارش ثبت شد');
    });
  });

  // Char counter
  $c.on('input','.nv-comment-form textarea',function(){
    var len=$(this).val().length,$cnt=$(this).closest('.nv-comment-form').find('.nv-char-counter');
    if(!$cnt.length)return;
    $cnt.text(NV.toPersian(len)).removeClass('warning danger');
    if(len>800)$cnt.addClass('warning');
    if(len>1000)$cnt.addClass('danger');
  });

  // Comment tabs
  $c.on('click','.nv-comment-tab',function(){
    var $b=$(this),tab=$b.data('tab');
    $b.siblings().removeClass('active');$b.addClass('active');
    var $list=$('#nv-comments-list');
    $list.html('<div class="nv-loading"></div>');
    NV.ajax('novel_get_comments',{post_id:pid,tab:tab,page:1},function(d){$list.html(d.html)});
  });

  // Pagination in comments
  $c.on('click','.nv-comments-pagination a',function(e){
    e.preventDefault();var pg=$(this).data('page');
    var sort=$c.find('.nv-comment-sort .nv-btn.active').data('sort')||'newest';
    var tab=$c.find('.nv-comment-tab.active').data('tab')||'comment';
    var $list=$('#nv-comments-list');
    $list.html('<div class="nv-loading"></div>');
    NV.ajax('novel_get_comments',{post_id:pid,sort:sort,tab:tab,page:pg},function(d){
      $list.html(d.html);NV.smoothScroll('#comments');
    });
  });

  // Submit main comment
  $c.on('submit','.nv-comment-form form',function(e){
    e.preventDefault();if(!NV.requireLogin())return;
    var $f=$(this),content=$f.find('textarea').val().trim(),
        spoiler=$f.find('[name=is_spoiler]').is(':checked')?1:0,
        tab=$c.find('.nv-comment-tab.active').data('tab')||'comment';
    if(!content)return;
    NV.ajax('novel_submit_comment',{post_id:pid,parent_id:0,content:content,is_spoiler:spoiler,type:tab},function(d){
      $f.find('textarea').val('');
      $('#nv-comments-list').prepend(d.html);
      NV.toast('دیدگاه ثبت شد');
    });
  });
})();

/* ═══════════════════════════════════════
   ۵. Rating
   ═══════════════════════════════════════ */
(function(){
  // Star rating
  var $stars=$('.nv-stars:not(.readonly)');
  $stars.on('mouseenter','.nv-star',function(){
    var val=$(this).data('value');
    $(this).parent().find('.nv-star').each(function(){$(this).toggleClass('filled',$(this).data('value')<=val)});
  });
  $stars.on('mouseleave',function(){
    var cur=$(this).data('current')||0;
    $(this).find('.nv-star').each(function(){$(this).toggleClass('filled',$(this).data('value')<=cur)});
  });
  $stars.on('click','.nv-star',function(){
    if(!NV.requireLogin())return;
    var $p=$(this).parent(),nid=$p.data('novel-id'),val=$(this).data('value');
    NV.ajax('novel_rate',{novel_id:nid,rating:val},function(d){
      $p.data('current',val);
      $p.find('.nv-star').each(function(){$(this).toggleClass('filled',$(this).data('value')<=val)});
      if(d.avg)$p.closest('.nv-rating-display,.nv-novel-info').find('.nv-rating-number').text(NV.toPersian(d.avg));
      if(d.count)$p.closest('.nv-rating-display,.nv-novel-info').find('.nv-rating-count').text('('+NV.formatNumber(d.count)+')');
      NV.toast('امتیاز ثبت شد');
    });
  });

  // Chapter vote
  $(document).on('click','.nv-chapter-vote-btn',function(){
    if(!NV.requireLogin())return;
    var $b=$(this),chid=$b.data('chapter-id'),vt=$b.data('vote');
    NV.ajax('novel_chapter_vote',{chapter_id:chid,vote_type:vt},function(d){
      $b.closest('.nv-chapter-votes').find('.nv-chapter-vote-btn').removeClass('active');
      if(d.active)$b.addClass('active');
      $b.closest('.nv-chapter-votes').find('[data-vote="like"] .vc').text(NV.toPersian(d.likes));
      $b.closest('.nv-chapter-votes').find('[data-vote="dislike"] .vc').text(NV.toPersian(d.dislikes));
      $b.addClass('nv-pulse');setTimeout(function(){$b.removeClass('nv-pulse')},300);
    });
  });
})();

/* ═══════════════════════════════════════
   ۶. Library
   ═══════════════════════════════════════ */
(function(){
  $(document).on('click','.nv-library-btn',function(e){
    e.stopPropagation();
    if(!NV.requireLogin())return;
    var $b=$(this),$dd=$b.next('.nv-library-dropdown');
    $('.nv-library-dropdown').not($dd).removeClass('open');
    $dd.toggleClass('open');
  });
  $(document).on('click','.nv-library-option',function(){
    var $o=$(this),nid=$o.data('novel-id'),list=$o.data('list');
    NV.ajax('novel_library_action',{novel_id:nid,list_type:list},function(d){
      $o.closest('.nv-library-dropdown').removeClass('open');
      var $btn=$o.closest('.nv-library-wrap').find('.nv-library-btn');
      $btn.text(d.label||'📚');
      NV.toast(d.msg||NovelAjax.strings.success);
    });
  });
  $(document).on('click',function(){$('.nv-library-dropdown').removeClass('open')});
})();

/* ═══════════════════════════════════════
   ۷. Follow
   ═══════════════════════════════════════ */
(function(){
  $(document).on('click','.nv-follow-btn',function(){
    if(!NV.requireLogin())return;
    var $b=$(this),type=$b.data('type'),tid=$b.data('target');
    NV.ajax('novel_toggle_follow',{type:type,target_id:tid},function(d){
      $b.toggleClass('active',d.following);
      $b.text(d.following?'✓ دنبال شده':'❤ فالو');
      if(d.count!==undefined){$b.closest('.nv-novel-info,.nv-mini-profile,.nv-author-header').find('.follower-count').text(NV.formatNumber(d.count))}
    });
  });
})();

/* ═══════════════════════════════════════
   ۸. Reader
   ═══════════════════════════════════════ */
(function(){
  var $r=$('.nv-reader');if(!$r.length)return;
  var $content=$r.find('.nv-reader-content'),$settings=$('.nv-reader-settings'),$prog=$('.nv-reader-progress');
  var chapterId=$r.data('chapter-id')||'';

  // Settings toggle
  $(document).on('click','.nv-reader-settings-btn',function(){$settings.toggleClass('open')});
  $(document).on('click',function(e){if(!$(e.target).closest('.nv-reader-settings,.nv-reader-settings-btn').length)$settings.removeClass('open')});

  // Restore saved settings
  var savedFS=localStorage.getItem('novel_reader_fontsize');
  var savedFont=localStorage.getItem('novel_reader_font');
  var savedBG=localStorage.getItem('novel_reader_bg');
  var savedLH=localStorage.getItem('novel_reader_lineheight');
  var savedW=localStorage.getItem('novel_reader_width');
  if(savedFS)$content.css('font-size',savedFS+'px');
  if(savedFont)$content.css('font-family',savedFont);
  if(savedLH)$content.css('line-height',savedLH);
  if(savedW)$r.css('max-width',savedW+'px');
  if(savedBG){try{var bg=JSON.parse(savedBG);$r.css({'background':bg.bg,'color':bg.color})}catch(e){}}

  // Font size
  $(document).on('input','#nv-reader-fontsize',function(){
    var v=$(this).val();$content.css('font-size',v+'px');localStorage.setItem('novel_reader_fontsize',v);
    $(this).next('.nv-range-val').text(NV.toPersian(v));
  });
  // Font family
  $(document).on('change','#nv-reader-font',function(){
    var v=$(this).val();$content.css('font-family',v);localStorage.setItem('novel_reader_font',v);
  });
  // BG presets
  $(document).on('click','.nv-reader-bg-preset',function(){
    var bg=$(this).data('bg'),color=$(this).data('color');
    $r.css({'background':bg,'color':color});
    localStorage.setItem('novel_reader_bg',JSON.stringify({bg:bg,color:color}));
    $(this).siblings().removeClass('active');$(this).addClass('active');
  });
  // Line height
  $(document).on('input','#nv-reader-lineheight',function(){
    var v=$(this).val();$content.css('line-height',v);localStorage.setItem('novel_reader_lineheight',v);
  });
  // Width
  $(document).on('input','#nv-reader-width',function(){
    var v=$(this).val();$r.css('max-width',v+'px');localStorage.setItem('novel_reader_width',v);
  });

  // Progress bar
  $(window).on('scroll',function(){
    var st=$(this).scrollTop(),dh=$(document).height()-$(window).height();
    if(dh>0)$prog.css('width',(st/dh*100)+'%');
  });

  // Keyboard
  $(document).on('keydown',function(e){
    if(e.target.tagName==='TEXTAREA'||e.target.tagName==='INPUT')return;
    if(e.key==='ArrowLeft'){var nl=$('.nv-reader-nav .nv-next-ch').attr('href');if(nl)location.href=nl}
    if(e.key==='ArrowRight'){var pl=$('.nv-reader-nav .nv-prev-ch').attr('href');if(pl)location.href=pl}
    if(e.key==='Escape'){$('.nv-reader').toggleClass('nv-fullscreen');$('.nv-header,.nv-footer,.nv-bottom-nav').toggle()}
  });

  // Reading time
  var wc=$content.text().split(/\s+/).filter(Boolean).length;
  var mins=Math.ceil(wc/200);
  $('.nv-reading-time-val').text(NV.toPersian(mins)+' دقیقه');
  $('.nv-word-count-val').text(NV.formatNumber(wc)+' کلمه');

  // Auto-bookmark
  var bk_key='novel_bm_'+chapterId;
  var savedPos=localStorage.getItem(bk_key);
  if(savedPos&&parseFloat(savedPos)>5){
    var $bm=$('<div class="nv-toast nv-toast-info" style="cursor:pointer">📌 ادامه از جای قبلی؟</div>').appendTo('body');
    $bm.on('click',function(){var dh=$(document).height()-$(window).height();$(window).scrollTop(dh*parseFloat(savedPos)/100);$bm.remove()});
    setTimeout(function(){$bm.remove()},5000);
  }
  $(window).on('scroll',NV.debounce(function(){
    var st=$(this).scrollTop(),dh=$(document).height()-$(window).height();
    if(dh>0)localStorage.setItem(bk_key,(st/dh*100).toFixed(1));
  },1000));

  // Paragraph bookmark (long press)
  var lpTimer;
  $content.on('touchstart','p',function(e){
    var $p=$(this);
    lpTimer=setTimeout(function(){
      var idx=$content.find('p').index($p);
      var txt=$p.text().substring(0,80);
      var $popup=$('<div class="nv-paragraph-popup nv-card" style="position:fixed;bottom:80px;left:50%;transform:translateX(-50%);padding:12px;z-index:5000;display:flex;gap:8px"><button class="nv-btn nv-btn-sm nv-btn-primary nv-bm-save" data-idx="'+idx+'">📌 نشانک</button><button class="nv-btn nv-btn-sm nv-btn-secondary nv-bm-copy">📋 کپی</button><button class="nv-btn nv-btn-sm nv-btn-ghost nv-bm-close">✕</button></div>');
      $('body').append($popup);
      $popup.find('.nv-bm-save').on('click',function(){
        if(NV.requireLogin())NV.ajax('novel_bookmark_paragraph',{chapter_id:chapterId,p_index:idx},function(){NV.toast('نشانک ذخیره شد')});
        $popup.remove();
      });
      $popup.find('.nv-bm-copy').on('click',function(){NV.copyToClipboard(txt);$popup.remove()});
      $popup.find('.nv-bm-close').on('click',function(){$popup.remove()});
    },600);
  });
  $content.on('touchend touchmove','p',function(){clearTimeout(lpTimer)});

  // Swipe nav
  var tsx=0,tsy=0;
  $r.on('touchstart',function(e){tsx=e.originalEvent.touches[0].clientX;tsy=e.originalEvent.touches[0].clientY});
  $r.on('touchend',function(e){
    var dx=e.originalEvent.changedTouches[0].clientX-tsx,dy=Math.abs(e.originalEvent.changedTouches[0].clientY-tsy);
    if(dy>80)return;
    if(dx<-100){var nl=$('.nv-next-ch').attr('href');if(nl)location.href=nl}
    if(dx>100){var pl=$('.nv-prev-ch').attr('href');if(pl)location.href=pl}
  });

  // Fullscreen
  $(document).on('click','.nv-fullscreen-btn',function(){
    $r.toggleClass('nv-fullscreen');
    var fs=$r.hasClass('nv-fullscreen');
    $('.nv-header,.nv-footer,.nv-bottom-nav,.nv-reader-toolbar .nv-chapter-banner').toggle(!fs);
    if(fs)$r.css({'max-width':'100%','padding':'20px 40px'});
    else{var sw=localStorage.getItem('novel_reader_width');$r.css({'max-width':(sw||800)+'px','padding':'20px 16px'})}
  });

  // TTS
  if('speechSynthesis' in window){
    $('.nv-tts-btn').removeClass('hidden');
    var utterance,speaking=false;
    $(document).on('click','.nv-tts-btn',function(){
      if(speaking){speechSynthesis.cancel();speaking=false;$(this).text('🔊');return}
      utterance=new SpeechSynthesisUtterance($content.text());
      utterance.lang='fa-IR';utterance.rate=parseFloat(localStorage.getItem('novel_tts_speed')||'1');
      utterance.onend=function(){speaking=false;$('.nv-tts-btn').text('🔊')};
      speechSynthesis.speak(utterance);speaking=true;$(this).text('⏸');
    });
  }

  // Ambient music
  var mood=$r.data('mood');
  if(mood&&mood!=='none'){
    var audio=new Audio(NovelAjax.themeUrl+'/assets/audio/'+mood+'.mp3');
    audio.loop=true;audio.volume=parseFloat(localStorage.getItem('novel_ambient_vol')||'0.3');
    var musicPlaying=false;
    $('.nv-ambient-btn').removeClass('hidden').on('click',function(){
      if(musicPlaying){audio.pause();musicPlaying=false;$(this).text('🎵')}
      else{audio.play().catch(function(){});musicPlaying=true;$(this).text('🔇')}
    });
  }
})();

/* ═══════════════════════════════════════
   ۹. Dashboard
   ═══════════════════════════════════════ */
(function(){
  var $d=$('.nv-dashboard');if(!$d.length)return;
  var $content=$d.find('.nv-dash-content');

  function loadTab(tab){
    $d.find('.nv-dash-tab').removeClass('active');
    $d.find('.nv-dash-tab[data-tab="'+tab+'"]').addClass('active');
    $content.html('<div class="nv-loading"></div>');
    NV.ajax('novel_dash_tab',{tab:tab},function(d){
      $content.hide().html(d.html).fadeIn(200);
    });
    var url=new URL(window.location);url.searchParams.set('tab',tab);
    history.pushState({tab:tab},'',url);
  }

  $d.on('click','.nv-dash-tab',function(){loadTab($(this).data('tab'))});
  window.addEventListener('popstate',function(e){if(e.state&&e.state.tab)loadTab(e.state.tab)});

  var params=new URLSearchParams(window.location.search);
  loadTab(params.get('tab')||'overview');
})();

/* ═══════════════════════════════════════
   ۱۰. Auth Forms
   ═══════════════════════════════════════ */
(function(){
  var $rf=$('#nv-register-form');
  if($rf.length){
    // Display name check
    $rf.on('input','[name=display_name]',NV.debounce(function(){
      var v=$(this).val().trim(),$fb=$(this).siblings('.nv-form-error');
      if(v.length<3){$fb.text('حداقل ۳ کاراکتر');return}
      NV.ajax('novel_check_display_name',{name:v},function(d){$fb.text(d.taken?'این نام قبلاً استفاده شده':'').css('color',d.taken?'var(--accent-red)':'')});
    },500));

    // Password strength
    $rf.on('input','[name=password]',function(){
      var v=$(this).val(),$bar=$(this).closest('.nv-form-group').find('.nv-strength-bar');
      var s=0;if(v.length>=6)s++;if(v.length>=10)s++;if(/[A-Z]/.test(v)&&/[0-9]/.test(v))s++;
      $bar.removeClass('nv-strength-weak nv-strength-medium nv-strength-strong');
      if(s>=3)$bar.addClass('nv-strength-strong');else if(s>=2)$bar.addClass('nv-strength-medium');else if(s>=1)$bar.addClass('nv-strength-weak');
    });

    // Password match
    $rf.on('input','[name=password_confirm]',function(){
      var pw=$rf.find('[name=password]').val(),c=$(this).val(),$fb=$(this).siblings('.nv-form-error');
      $fb.text(c&&pw!==c?'رمز عبور مطابقت ندارد':'');
    });

    // Submit
    $rf.on('submit',function(e){
      e.preventDefault();var $f=$(this),$btn=$f.find('[type=submit]');
      $btn.prop('disabled',true).text(NovelAjax.strings.loading);
      NV.ajax('novel_register',{
        display_name:$f.find('[name=display_name]').val(),
        email:$f.find('[name=email]').val(),
        password:$f.find('[name=password]').val(),
        password_confirm:$f.find('[name=password_confirm]').val()
      },function(d){
        NV.toast(d.msg||'ثبت‌نام موفق');
        setTimeout(function(){location.href=d.redirect||NovelAjax.dashboardUrl},1000);
      },function(){$btn.prop('disabled',false).text('ثبت‌نام')});
    });
  }

  // Login
  var $lf=$('#nv-login-form');
  if($lf.length){
    $lf.on('submit',function(e){
      e.preventDefault();var $f=$(this),$btn=$f.find('[type=submit]');
      $btn.prop('disabled',true).text(NovelAjax.strings.loading);
      NV.ajax('novel_login',{
        login:$f.find('[name=login]').val(),
        password:$f.find('[name=password]').val(),
        remember:$f.find('[name=remember]').is(':checked')?1:0
      },function(d){
        var redir=new URLSearchParams(location.search).get('redirect_to');
        location.href=redir||d.redirect||NovelAjax.dashboardUrl;
      },function(){$btn.prop('disabled',false).text('ورود')});
    });
  }

  // Password toggle
  $(document).on('click','.nv-password-toggle',function(){
    var $inp=$(this).siblings('input');
    var t=$inp.attr('type')==='password'?'text':'password';
    $inp.attr('type',t);$(this).text(t==='password'?'👁':'👁‍🗨');
  });
})();

/* ═══════════════════════════════════════
   ۱۱. Novel Page
   ═══════════════════════════════════════ */
(function(){
  var $n=$('.nv-novel-single');if(!$n.length)return;

  // Tabs
  $n.on('click','.nv-novel-tab',function(){
    var tab=$(this).data('tab');
    $(this).siblings().removeClass('active');$(this).addClass('active');
    $n.find('.nv-novel-tab-panel').removeClass('active');
    $n.find('.nv-novel-tab-panel[data-panel="'+tab+'"]').addClass('active');
  });

  // Volume accordion
  $n.on('click','.nv-volume-header',function(){
    $(this).toggleClass('collapsed').next('.nv-volume-chapters').slideToggle(200);
    $(this).find('.chevron').toggleClass('rotated');
  });

  // Share
  $n.on('click','.nv-share-btn',function(){
    var type=$(this).data('share'),url=encodeURIComponent(window.location.href),
        title=encodeURIComponent(document.title);
    var links={
      telegram:'https://t.me/share/url?url='+url+'&text='+title,
      whatsapp:'https://wa.me/?text='+title+'%20'+url,
      twitter:'https://twitter.com/intent/tweet?url='+url+'&text='+title,
      copy:null
    };
    if(type==='copy'){NV.copyToClipboard(window.location.href)}
    else if(links[type]){window.open(links[type],'_blank','width=600,height=400')}
  });

  // Age rating
  var ageWarn=$n.data('age-rating');
  if(ageWarn==='18+'){
    var m='<div class="nv-modal-overlay open" id="nv-age-modal"><div class="nv-modal" style="text-align:center"><h3>⚠️ هشدار رده سنی</h3><p style="margin:12px 0">این محتوا برای افراد بالای ۱۸ سال است.</p><button class="nv-btn nv-btn-primary" onclick="$(\'#nv-age-modal\').remove()">ادامه می‌دهم</button><a href="/" class="nv-btn nv-btn-ghost" style="margin-right:8px">بازگشت</a></div></div>';
    $('body').append(m);
  }

  // Synopsis expand
  $n.on('click','.nv-synopsis-toggle',function(){
    $n.find('.nv-novel-synopsis').toggleClass('collapsed');
    $(this).text($n.find('.nv-novel-synopsis').hasClass('collapsed')?'بیشتر...':'کمتر');
  });
})();

/* ═══════════════════════════════════════
   ۱۲. Archive
   ═══════════════════════════════════════ */
(function(){
  var $a=$('.nv-archive');if(!$a.length)return;

  function reloadArchive(){
    var params={};
    $a.find('.nv-filter-pill.active').each(function(){
      var k=$(this).data('filter'),v=$(this).data('value');params[k]=v;
    });
    params.sort=$a.find('.nv-sort-btn.active').data('sort')||'latest';
    params.view=$a.find('.nv-view-toggle button.active').data('view')||'grid';
    params.pg=1;
    var qs=$.param(params);
    history.pushState(params,'','?'+qs);
    var $list=$a.find('.nv-archive-results');
    $list.html('<div class="nv-loading"></div>');
    NV.ajax('novel_archive_filter',params,function(d){$list.html(d.html)});
  }

  $a.on('click','.nv-filter-pill',function(){
    var $g=$(this).closest('.nv-filter-pills');
    if($(this).data('value')==='all')$g.find('.nv-filter-pill').removeClass('active');
    else $g.find('[data-value="all"]').removeClass('active');
    $(this).toggleClass('active');
    if(!$g.find('.active').length)$g.find('[data-value="all"]').addClass('active');
    reloadArchive();
  });
  $a.on('click','.nv-sort-btn',function(){$(this).siblings().removeClass('active');$(this).addClass('active');reloadArchive()});
  $a.on('click','.nv-view-toggle button',function(){
    $(this).siblings().removeClass('active');$(this).addClass('active');
    localStorage.setItem('novel_archive_view',$(this).data('view'));reloadArchive();
  });
  // Load more
  $a.on('click','.nv-load-more',function(){
    var $b=$(this),pg=($b.data('page')||1)+1;$b.data('page',pg);
    $b.prop('disabled',true).text(NovelAjax.strings.loading);
    var params={pg:pg};
    $a.find('.nv-filter-pill.active').each(function(){params[$(this).data('filter')]=$(this).data('value')});
    params.sort=$a.find('.nv-sort-btn.active').data('sort')||'latest';
    NV.ajax('novel_archive_filter',params,function(d){
      if(d.html)$a.find('.nv-archive-results .nv-grid').append(d.html);
      if(d.hasMore)$b.prop('disabled',false).text('بیشتر');else $b.remove();
    });
  });

  // Init view from localStorage
  var sv=localStorage.getItem('novel_archive_view');
  if(sv)$a.find('.nv-view-toggle button[data-view="'+sv+'"]').click();
})();

/* ═══════════════════════════════════════
   ۱۳. Discussion Room
   ═══════════════════════════════════════ */
(function(){
  var $room=$('.nv-discuss');if(!$room.length)return;
  var roomId=$room.data('room-id'),lastId=0,pollTimer=null;
  var $msgs=$room.find('.nv-discuss-messages');

  function scrollBottom(){$msgs[0].scrollTop=$msgs[0].scrollHeight}

  function appendMsg(msg){
    var spoilerCls=msg.is_spoiler?'spoiler':'';
    var replyHtml=msg.reply_preview?'<div class="nv-comment-ref">↩ '+msg.reply_preview+'</div>':'';
    var h='<div class="nv-discuss-msg '+spoilerCls+'" data-msg-id="'+msg.id+'">'+
      '<img class="nv-discuss-msg-avatar" src="'+msg.avatar+'" width="28" height="28" loading="lazy" alt="">'+
      '<div><div class="nv-discuss-msg-name">'+msg.name+'</div>'+replyHtml+
      '<div class="nv-discuss-msg-content">'+msg.message+'</div>'+
      '<div class="nv-discuss-msg-time">'+msg.time+'</div></div></div>';
    $msgs.append(h);scrollBottom();
  }

  function poll(){
    NV.ajax('novel_discuss_poll',{room_id:roomId,last_id:lastId},function(d){
      if(d.messages&&d.messages.length){
        d.messages.forEach(appendMsg);lastId=d.last_id;
      }
    });
    pollTimer=setTimeout(poll,5000);
  }

  // Init load
  NV.ajax('novel_discuss_poll',{room_id:roomId,last_id:0},function(d){
    $msgs.empty();
    if(d.messages)d.messages.forEach(appendMsg);
    if(d.last_id)lastId=d.last_id;
    scrollBottom();
    pollTimer=setTimeout(poll,5000);
  });

  // Send
  $room.find('.nv-discuss-send').on('click',function(){
    if(!NV.requireLogin())return;
    var $inp=$room.find('.nv-discuss-input .nv-input'),msg=$inp.val().trim();
    if(!msg)return;
    var replyTo=$room.data('reply-to')||0;
    var spoiler=$room.find('.nv-discuss-spoiler-check').is(':checked')?1:0;
    NV.ajax('novel_discuss_send',{room_id:roomId,message:msg,is_spoiler:spoiler,reply_to:replyTo},function(d){
      $inp.val('');$room.removeData('reply-to');$room.find('.nv-discuss-reply-preview').remove();
      if(d.msg_data)appendMsg(d.msg_data);
    });
  });
  $room.find('.nv-discuss-input .nv-input').on('keydown',function(e){
    if(e.key==='Enter'&&!e.shiftKey){e.preventDefault();$room.find('.nv-discuss-send').click()}
  });

  // Reply
  $room.on('click','.nv-discuss-msg',function(e){
    if($(e.target).closest('.nv-discuss-msg-content.spoiler:not(.revealed)').length)return;
    var id=$(this).data('msg-id'),name=$(this).find('.nv-discuss-msg-name').text();
    $room.data('reply-to',id);
    $room.find('.nv-discuss-reply-preview').remove();
    $room.find('.nv-discuss-input').prepend('<div class="nv-discuss-reply-preview nv-comment-ref" style="margin-bottom:4px">↩ '+name+' <span style="cursor:pointer" onclick="$(this).parent().remove();$(\'.nv-discuss\').removeData(\'reply-to\')">✕</span></div>');
  });

  // Spoiler reveal
  $room.on('click','.nv-discuss-msg.spoiler:not(.revealed) .nv-discuss-msg-content',function(){
    $(this).closest('.nv-discuss-msg').addClass('revealed');
  });

  $(window).on('beforeunload',function(){clearTimeout(pollTimer)});
})();

/* ═══════════════════════════════════════
   ۱۴. Quiz
   ═══════════════════════════════════════ */
(function(){
  var $q=$('.nv-quiz-play');if(!$q.length)return;
  var quizId=$q.data('quiz-id'),questions=[],current=0,answers=[],timer,timeLeft;

  function showQuestion(){
    if(current>=questions.length){submitQuiz();return}
    var q=questions[current];
    timeLeft=q.time||20;
    var dots='';questions.forEach(function(_,i){dots+='<div class="nv-quiz-progress-dot '+(i<current?'done':i===current?'current':'')+'"></div>'});
    var opts='';q.options.forEach(function(o,i){opts+='<div class="nv-quiz-option" data-idx="'+i+'">'+o+'</div>'});
    $q.html('<div class="nv-quiz-progress">'+dots+'</div><div class="nv-quiz-timer">'+NV.toPersian(timeLeft)+'</div><div class="nv-quiz-question">'+q.question+'</div><div class="nv-quiz-options">'+opts+'</div>');
    startTimer();
  }

  function startTimer(){
    clearInterval(timer);
    timer=setInterval(function(){
      timeLeft--;$q.find('.nv-quiz-timer').text(NV.toPersian(timeLeft)).toggleClass('danger',timeLeft<=5);
      if(timeLeft<=0){clearInterval(timer);answers.push({qid:questions[current].id,selected:null,time:questions[current].time||20});current++;showQuestion()}
    },1000);
  }

  $q.on('click','.nv-quiz-option',function(){
    clearInterval(timer);
    var idx=$(this).data('idx'),elapsed=(questions[current].time||20)-timeLeft;
    answers.push({qid:questions[current].id,selected:idx,time:elapsed});
    $(this).addClass('selected');
    setTimeout(function(){current++;showQuestion()},300);
  });

  function submitQuiz(){
    $q.html('<div class="nv-loading"></div>');
    NV.ajax('novel_quiz_submit',{quiz_id:quizId,answers:JSON.stringify(answers)},function(d){
      $q.html('<div class="nv-quiz-result"><h3>نتیجه</h3><div class="nv-quiz-score">'+NV.toPersian(d.score)+'/'+NV.toPersian(d.total)+'</div>'+(d.coins?'<p>🪙 '+NV.toPersian(d.coins)+' سکه دریافت کردید!</p>':'')+'<a href="'+d.leaderboard_url+'" class="nv-btn nv-btn-secondary" style="margin-top:12px">🏆 جدول رتبه‌بندی</a></div>');
    });
  }

  // Start
  NV.ajax('novel_quiz_start',{quiz_id:quizId},function(d){
    questions=d.questions;current=0;answers=[];showQuestion();
  });
})();

/* ═══════════════════════════════════════
   ۱۵. Predictions
   ═══════════════════════════════════════ */
(function(){
  $(document).on('click','.nv-prediction-option',function(){
    if(!NV.requireLogin())return;
    var $o=$(this),pid=$o.data('prediction-id'),opt=$o.data('option');
    NV.ajax('novel_prediction_vote',{prediction_id:pid,option:opt},function(d){
      $o.closest('.nv-prediction-options').find('.nv-prediction-option').addClass('disabled').css('pointer-events','none');
      $o.addClass('active');NV.toast('رأی شما ثبت شد');
      if(d.counts){$o.closest('.nv-prediction-options').find('.nv-prediction-option').each(function(i){$(this).find('.pred-count').text(NV.toPersian(d.counts[i]||0))})}
    });
  });
})();

/* ═══════════════════════════════════════
   ۱۶. Mini Profile
   ═══════════════════════════════════════ */
(function(){
  var hTimer,$popup=null,cache={};
  $(document).on('mouseenter','[data-user-id]',function(){
    var $el=$(this),uid=$el.data('user-id');
    hTimer=setTimeout(function(){
      if(cache[uid]){showPopup($el,cache[uid]);return}
      NV.ajax('novel_mini_profile',{user_id:uid},function(d){cache[uid]=d.html;showPopup($el,d.html)});
    },300);
  });
  $(document).on('mouseleave','[data-user-id]',function(){clearTimeout(hTimer);setTimeout(function(){if($popup&&!$popup.is(':hover'))removePopup()},200)});

  function showPopup($el,html){
    removePopup();
    $popup=$('<div class="nv-mini-profile-popup" style="position:absolute;z-index:3000">'+html+'</div>').appendTo('body');
    var off=$el.offset();
    $popup.css({top:off.top+$el.outerHeight()+4,right:Math.max(10,$(window).width()-off.left-$popup.outerWidth())});
    $popup.on('mouseleave',removePopup);
  }
  function removePopup(){if($popup){$popup.remove();$popup=null}}
})();

/* ═══════════════════════════════════════
   ۱۷. Pagination
   ═══════════════════════════════════════ */
(function(){
  $(document).on('click','.nv-pagination a',function(e){
    e.preventDefault();var href=$(this).attr('href');
    if(href)location.href=href;
  });
  $(document).on('click','.nv-load-more-btn',function(){
    var $b=$(this),pg=parseInt($b.data('page')||1)+1,action=$b.data('action'),params=$b.data('params')||{};
    params.pg=pg;
    $b.prop('disabled',true).text(NovelAjax.strings.loading);
    NV.ajax(action,params,function(d){
      if(d.html)$b.before(d.html);
      if(d.hasMore){$b.data('page',pg).prop('disabled',false).text('بیشتر')}else{$b.remove()}
    });
  });
})();

/* ═══════════════════════════════════════
   ۱۸. Coins
   ═══════════════════════════════════════ */
(function(){
  // Buy chapter
  $(document).on('click','.nv-buy-chapter',function(){
    if(!NV.requireLogin())return;
    var $b=$(this),chid=$b.data('chapter-id'),cost=$b.data('cost');
    if(!confirm('آیا از خرید این قسمت با '+NV.toPersian(cost)+' سکه مطمئنید؟'))return;
    $b.prop('disabled',true);
    NV.ajax('novel_buy_chapter',{chapter_id:chid},function(d){
      NV.toast(d.msg||'قسمت باز شد!');
      if(d.content){$('.nv-reader-content').html(d.content);$b.closest('.nv-vip-lock').remove()}
      if(d.balance!==undefined)$('#nv-coin-count').text(NV.toPersian(d.balance));
    },function(){$b.prop('disabled',false)});
  });
})();

/* ═══════════════════════════════════════
   ۱۹. Polls
   ═══════════════════════════════════════ */
(function(){
  $(document).on('click','.nv-poll-option:not(.voted)',function(){
    if(!NV.requireLogin())return;
    var $o=$(this),pid=$o.data('poll-id'),oid=$o.data('option-id');
    NV.ajax('novel_poll_vote',{poll_id:pid,option_id:oid},function(d){
      var $wrap=$o.closest('.nv-poll-options');
      $wrap.find('.nv-poll-option').addClass('voted').css('cursor','default');
      if(d.results){$wrap.html(d.html)}
      NV.toast('رأی شما ثبت شد');
    });
  });
})();

/* ═══════════════════════════════════════
   ۲۰. Add/Edit Forms
   ═══════════════════════════════════════ */
(function(){
  // Cover preview
  $(document).on('change','.nv-cover-upload',function(){
    var f=this.files[0];if(!f)return;
    var r=new FileReader();r.onload=function(e){$('.nv-cover-preview').attr('src',e.target.result).show()};r.readAsDataURL(f);
  });

  // Word count
  $(document).on('input','.nv-chapter-content-editor',function(){
    var wc=$(this).val().split(/\s+/).filter(Boolean).length;
    $('.nv-word-count').text(NV.formatNumber(wc)+' کلمه');
  });

  // Chapter number check
  $(document).on('blur','[name=chapter_number]',NV.debounce(function(){
    var num=$(this).val(),nid=$('[name=novel_parent]').val(),$fb=$(this).siblings('.nv-form-error');
    if(!num||!nid)return;
    NV.ajax('novel_check_chapter_number',{novel_id:nid,number:num},function(d){
      $fb.text(d.exists?'این شماره قبلاً استفاده شده':'');
    });
  },400));

  // Novel form submit
  $(document).on('submit','#nv-novel-form',function(e){
    e.preventDefault();
    var fd=new FormData(this);fd.append('action','novel_save_novel');fd.append('nonce',NovelAjax.nonce);
    var $btn=$(this).find('[type=submit]');$btn.prop('disabled',true);
    $.ajax({url:NovelAjax.url,type:'POST',data:fd,processData:false,contentType:false,
      success:function(r){if(r.success){NV.toast(r.data.msg);if(r.data.redirect)setTimeout(function(){location.href=r.data.redirect},800)}else{NV.toast(r.data.msg||NovelAjax.strings.error,'error')}$btn.prop('disabled',false)},
      error:function(){NV.toast(NovelAjax.strings.error,'error');$btn.prop('disabled',false)}
    });
  });

  // Chapter form submit
  $(document).on('submit','#nv-chapter-form',function(e){
    e.preventDefault();
    var fd=new FormData(this);fd.append('action','novel_save_chapter');fd.append('nonce',NovelAjax.nonce);
    var $btn=$(this).find('[type=submit]');$btn.prop('disabled',true);
    $.ajax({url:NovelAjax.url,type:'POST',data:fd,processData:false,contentType:false,
      success:function(r){if(r.success){NV.toast(r.data.msg);if(r.data.redirect)setTimeout(function(){location.href=r.data.redirect},800)}else{NV.toast(r.data.msg||NovelAjax.strings.error,'error')}$btn.prop('disabled',false)},
      error:function(){NV.toast(NovelAjax.strings.error,'error');$btn.prop('disabled',false)}
    });
  });

  // Delete confirm
  $(document).on('click','.nv-delete-item',function(e){
    e.preventDefault();
    if(!confirm(NovelAjax.strings.confirm_delete))return;
    var $b=$(this),action=$b.data('action'),id=$b.data('id');
    NV.ajax(action,{id:id},function(d){NV.toast(d.msg||'حذف شد');if(d.redirect)location.href=d.redirect;else $b.closest('tr,.nv-card,.nv-chapter-list-item').fadeOut(300)});
  });
})();

/* ═══════════════════════════════════════
   ۲۱. Notification Refresh
   ═══════════════════════════════════════ */
(function(){
  if(!NovelAjax.isLoggedIn)return;
  setInterval(function(){
    NV.ajax('novel_unread_count',{},function(d){
      var $b=$('.nv-notif-badge[data-type="notifications"]');
      if(d.count>0)$b.text(NV.toPersian(d.count)).show();else $b.hide();
    });
  },60000);
})();

/* ═══════════════════════════════════════
   ۲۲. Avatar Picker
   ═══════════════════════════════════════ */
(function(){
  $(document).on('click','.nv-avatar-option',function(){
    $(this).siblings().removeClass('selected');$(this).addClass('selected');
  });
  $(document).on('click','#nv-save-avatar',function(){
    var id=$('.nv-avatar-option.selected').data('avatar-id');
    if(!id){NV.toast('یک آواتار انتخاب کنید','info');return}
    NV.ajax('novel_set_avatar',{avatar_id:id},function(){
      NV.toast('آواتار ذخیره شد');
      $('.nv-header-btn img,.nv-dash-sidebar .nv-avatar').attr('src',$('.nv-avatar-option.selected img').attr('src'));
    });
  });
})();

/* ═══════════════════════════════════════
   ۲۳. Lazy Load + Image Error
   ═══════════════════════════════════════ */
(function(){
  if('IntersectionObserver' in window){
    var io=new IntersectionObserver(function(entries){
      entries.forEach(function(entry){
        if(entry.isIntersecting){
          var img=entry.target;
          if(img.dataset.src){img.src=img.dataset.src;img.removeAttribute('data-src')}
          io.unobserve(img);
        }
      });
    },{rootMargin:'200px'});
    document.querySelectorAll('img[data-src]').forEach(function(img){io.observe(img)});
  }
  $(document).on('error','img',function(){
    var def=$(this).data('default')||'';
    if(def&&this.src!==def)this.src=def;
  });
})();

/* ═══════════════════════════════════════
   ۲۴. Accessibility
   ═══════════════════════════════════════ */
(function(){
  // Escape closes everything
  $(document).on('keydown',function(e){
    if(e.key!=='Escape')return;
    $('.nv-modal-overlay.open').last().each(function(){NV.modal.close('#'+this.id)});
    $('.nv-dropdown.open').removeClass('open');
    $('.nv-mobile-menu.open').removeClass('open');$('.nv-mobile-overlay.open').removeClass('open');
  });

  // Tab trap in modals
  $(document).on('keydown','.nv-modal-overlay.open',function(e){
    if(e.key!=='Tab')return;
    var $f=$(this).find('a,button,input,textarea,select,[tabindex]:not([tabindex="-1"])').filter(':visible');
    if(!$f.length)return;
    if(e.shiftKey){if(document.activeElement===$f.first()[0]){e.preventDefault();$f.last().focus()}}
    else{if(document.activeElement===$f.last()[0]){e.preventDefault();$f.first().focus()}}
  });

  // aria-expanded
  $(document).on('click','[aria-expanded]',function(){
    var exp=$(this).attr('aria-expanded')==='true'?'false':'true';$(this).attr('aria-expanded',exp);
  });
})();

})(jQuery);