
<?php
// Shared footer include - common scripts for toasts, smooth scroll, and small handlers
?>
<script>
(function(){
	// Auto-hide toasts after 5s
	document.querySelectorAll('.toast').forEach(function(t){
		setTimeout(function(){ if (t && t.parentNode) t.parentNode.removeChild(t); }, 5000);
	});

	// Smooth scrolling for anchor links
	document.querySelectorAll('a[href^="#"]').forEach(function(anchor){
		anchor.addEventListener('click', function(e){
			var target = document.querySelector(this.getAttribute('href'));
			if (target) {
				e.preventDefault();
				target.scrollIntoView({ behavior: 'smooth', block: 'start' });
			}
		});
	});

	// Inline delete-image button handler (if present)
	var delBtn = document.getElementById('delete-image-inline-btn');
	if (delBtn) {
		delBtn.addEventListener('click', function(){
			if (!confirm('هل أنت متأكد أنك تريد حذف الصورة المرفقة بالوثيقة نهائياً؟')) return;
			var form = document.getElementById('delete-image-form');
			if (form) form.submit();
		});
	}

	// Optional auto-reload when body has data-reload (milliseconds)
	try {
		var reloadMs = parseInt(document.body.getAttribute('data-reload'));
		if (!isNaN(reloadMs) && reloadMs > 0) {
			setTimeout(function(){ location.reload(); }, reloadMs);
		}
	} catch(e){}
})();
</script>
<script src="assets/scripts.js"></script>

