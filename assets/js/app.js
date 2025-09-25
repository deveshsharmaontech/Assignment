// Live search autocomplete (simple)
$(function(){
  const $q = $('input[name="q"]');
  if ($q.length===0) return;
  const $list = $('<div class="list-group position-absolute bg-white" id="autocomplete" style="z-index:1000; width:100%"></div>').hide();
  $q.after($list).parent().css('position','relative');
  let lastTerm = '';
  $q.on('input', function(){
    const term = $(this).val().toString().trim();
    if (term.length < 2) { $list.hide().empty(); return; }
    if (term === lastTerm) return; lastTerm = term;
    // Use relative path from public/ to api/
    $.getJSON('../api/search.php', { q: term }, function(resp){
      $list.empty();
      if (!resp.ok || resp.results.length===0) { $list.hide(); return; }
      resp.results.forEach(function(r){
        const $a = $('<a class="list-group-item list-group-item-action" href="#"></a>').text(r.name);
        $a.on('click', function(e){ e.preventDefault(); window.location.href = './product.php?slug='+encodeURIComponent(r.slug); });
        $list.append($a);
      });
      $list.show();
    });
  });
  $(document).on('click', function(e){ if (!$(e.target).closest('#autocomplete, input[name="q"]').length) { $list.hide(); } });
});

