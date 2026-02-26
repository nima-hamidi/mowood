(function($){
'use strict';

var NA=window.NovelAdmin||{};
function adminAjax(action,data,cb){
  $.post(NA.url,$.extend({action:action,nonce:NA.nonce},data))
  .done(function(r){if(r.success&&cb)cb(r.data);else if(!r.success)alert(r.data&&r.data.msg?r.data.msg:'خطا')})
  .fail(function(){alert('خطای اتصال')});
}

/* ۱. Modules Toggle */
$(document).on('change','.novel-module-toggle',function(){
  var key=$(this).data('key'),active=$(this).is(':checked')?1:0;
  var $card=$(this).closest('.novel-module-card');
  // Check deps
  if(active){
    var deps=$(this).data('deps');
    if(deps){
      var missing=[];
      deps.split(',').forEach(function(d){if(!$('.novel-module-toggle[data-key="'+d.trim()+'"]').is(':checked'))missing.push(d.trim())});
      if(missing.length){alert('ابتدا ماژول(های) '+missing.join('، ')+' را فعال کنید');$(this).prop('checked',false);return}
    }
  }
  adminAjax('novel_toggle_module',{module:key,active:active},function(){
    $card.toggleClass('active',!!active);
  });
});

/* ۲. Homepage Sections Sortable */
$(function(){
  var $list=$('#novel-homepage-sortable');
  if(!$list.length)return;
  $list.sortable({
    handle:'.handle',placeholder:'ui-sortable-placeholder',
    update:function(){
      var order=[];
      $list.find('.novel-sortable-item').each(function(i){
        order.push({key:$(this).data('key'),active:$(this).find('input').is(':checked')?1:0,order:i+1});
      });
      adminAjax('novel_save_homepage_order',{sections:JSON.stringify(order)});
    }
  });
  $list.on('change','input[type=checkbox]',function(){$list.sortable('option','update').call($list)});
});

/* ۳. Meta Boxes */
$(function(){
  // Anime/Manga URL toggle
  $('[name=has_anime]').on('change',function(){$('#anime-url-wrap').toggle(this.checked)});
  $('[name=has_manga]').on('change',function(){$('#manga-url-wrap').toggle(this.checked)});
});

/* ۴. Reports Bulk Actions */
$(document).on('click','.novel-report-action',function(){
  var id=$(this).data('id'),action=$(this).data('action'),$row=$(this).closest('tr');
  adminAjax('novel_report_action',{report_id:id,report_action:action},function(d){
    $row.find('.novel-status-badge').attr('class','novel-status-badge novel-status-'+action).text(d.label||action);
  });
});

/* ۵. Polls CRUD */
$(document).on('click','#novel-add-poll-option',function(){
  var idx=$('.novel-poll-option-row').length;
  $(this).before('<div class="novel-poll-option-row novel-admin-field"><input type="text" name="poll_options['+idx+']" placeholder="گزینه '+(idx+1)+'"><button type="button" class="button novel-remove-poll-option">✕</button></div>');
});
$(document).on('click','.novel-remove-poll-option',function(){$(this).parent().remove()});
$(document).on('click','.novel-close-poll',function(){
  var id=$(this).data('id');
  if(!confirm('نظرسنجی بسته شود؟'))return;
  adminAjax('novel_close_poll',{poll_id:id},function(){location.reload()});
});

/* ۶. Quiz CRUD */
$(document).on('click','#novel-add-question',function(){
  var idx=$('.novel-question-row').length;
  var h='<div class="novel-question-row novel-admin-card" style="margin-top:8px"><strong>سوال '+(idx+1)+'</strong><div class="novel-admin-field"><textarea name="questions['+idx+'][question]" rows="2" placeholder="متن سوال"></textarea></div>';
  for(var i=0;i<4;i++)h+='<div class="novel-admin-field"><input type="text" name="questions['+idx+'][options]['+i+']" placeholder="گزینه '+(i+1)+'"></div>';
  h+='<div class="novel-admin-field"><label>پاسخ صحیح: <select name="questions['+idx+'][correct]"><option value="0">گزینه ۱</option><option value="1">گزینه ۲</option><option value="2">گزینه ۳</option><option value="3">گزینه ۴</option></select></label></div><button type="button" class="button novel-remove-question">حذف سوال</button></div>';
  $(this).before(h);
});
$(document).on('click','.novel-remove-question',function(){$(this).closest('.novel-question-row').remove()});

/* ۷. Banners */
$(document).on('click','.novel-banner-approve,.novel-banner-reject',function(){
  var id=$(this).data('id'),action=$(this).hasClass('novel-banner-approve')?'approved':'rejected',$row=$(this).closest('tr');
  if(action==='rejected'){
    var note=prompt('دلیل رد (اختیاری):');
    adminAjax('novel_banner_action',{banner_id:id,banner_action:action,note:note||''},function(d){
      $row.find('.novel-status-badge').attr('class','novel-status-badge novel-status-rejected').text('رد شده');
    });
  }else{
    adminAjax('novel_banner_action',{banner_id:id,banner_action:action},function(d){
      $row.find('.novel-status-badge').attr('class','novel-status-badge novel-status-approved').text('تأیید شده');
    });
  }
});

/* ۸. Payouts */
$(document).on('click','.novel-process-payout',function(){
  var id=$(this).data('id'),action=$(this).data('action');
  if(!confirm('آیا مطمئنید؟'))return;
  adminAjax('novel_process_payout',{payout_id:id,payout_action:action},function(){location.reload()});
});

/* ۹. Grant Coins */
$(document).on('submit','#novel-grant-coins-form',function(e){
  e.preventDefault();
  var uid=$('[name=grant_user_id]').val(),amount=$('[name=grant_amount]').val(),reason=$('[name=grant_reason]').val();
  if(!uid||!amount){alert('کاربر و تعداد الزامی است');return}
  adminAjax('novel_grant_coins',{user_id:uid,amount:amount,reason:reason},function(d){
    alert(d.msg||'سکه اعطا شد');
    $('[name=grant_amount]').val('');$('[name=grant_reason]').val('');
  });
});

/* ۱۰. Admin Banner Preview */
$(document).on('input','#novel-banner-text',function(){$('.novel-banner-preview').text($(this).val()||'پیش‌نمایش بنر')});
$(document).on('change','#novel-banner-color',function(){
  var c=$(this).val();$('.novel-banner-preview').attr('class','novel-banner-preview '+c);
});

/* ۱۱. Maintenance Mode */
$(document).on('change','#novel-maintenance-toggle',function(){
  if($(this).is(':checked')&&!confirm('⚠️ سایت برای کاربران غیرفعال می‌شود. ادامه؟')){$(this).prop('checked',false)}
});

/* ۱۲. Daily Highlight */
$(document).on('input','#novel-highlight-search',NV_debounce(function(){
  var q=$(this).val();if(q.length<2)return;
  adminAjax('novel_search_chapters',{q:q},function(d){$('#novel-highlight-results').html(d.html)});
},400));
$(document).on('click','.novel-highlight-select',function(){
  var chid=$(this).data('id'),title=$(this).text();
  $('[name=daily_highlight_id]').val(chid);$('#novel-highlight-search').val(title);$('#novel-highlight-results').empty();
});

function NV_debounce(fn,w){var t;return function(){var a=arguments,c=this;clearTimeout(t);t=setTimeout(function(){fn.apply(c,a)},w)}}

/* ۱۳. Settings Save */
$(document).on('submit','#novel-settings-form',function(e){
  e.preventDefault();
  var data=$(this).serializeArray();var obj={};data.forEach(function(d){obj[d.name]=d.value});
  adminAjax('novel_save_settings',{settings:JSON.stringify(obj)},function(){
    var $btn=$('#novel-settings-form [type=submit]');
    $btn.text('✓ ذخیره شد');setTimeout(function(){$btn.text('ذخیره تنظیمات')},2000);
  });
});

// Admin Tabs
$(document).on('click','.novel-admin-tab',function(){
  $(this).siblings().removeClass('active');$(this).addClass('active');
  var tab=$(this).data('tab');
  $(this).closest('.novel-admin-card').find('.novel-admin-tab-panel').hide();
  $(this).closest('.novel-admin-card').find('.novel-admin-tab-panel[data-panel="'+tab+'"]').show();
});

})(jQuery);