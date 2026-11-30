document.addEventListener('DOMContentLoaded', function () {
	var btn = document.querySelector('.nav-toggle');
	var nav = document.getElementById('primary-nav');
	if (!btn || !nav) return;
	btn.addEventListener('click', function () {
		var open = nav.classList.toggle('open');
		btn.setAttribute('aria-expanded', open ? 'true' : 'false');
	});
});

// Slideshow arrows
document.addEventListener('DOMContentLoaded', function () {
	document.querySelectorAll('.slideshow').forEach(function (s) {
		if (s.children.length < 2) return;
		var nav = document.createElement('div');
		nav.className = 'slider-nav';
		nav.innerHTML = '<button type="button" aria-label="Previous photo">‹</button><button type="button" aria-label="Next photo">›</button>';
		s.after(nav);
		var step = function (d) { s.scrollBy({ left: d * s.clientWidth, behavior: 'smooth' }); };
		nav.children[0].onclick = function () { step(-1); };
		nav.children[1].onclick = function () { step(1); };
	});
});
