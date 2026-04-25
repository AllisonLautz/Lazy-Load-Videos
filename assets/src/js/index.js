const lazyLoadEmbeds = () => {
	document.addEventListener("click", (e) => {
		const button = e.target.closest(".llv-video-placeholder button");
		if (!button) return;

		const target = button.closest(".llv-video-placeholder");
		if (!target) return;

		if (target.parentElement.querySelector("iframe")) return;
		target.classList.contains("active")
			? target.classList.remove("active")
			: target.classList.add("active");
		const provider = target.dataset.provider;
		const id = target.dataset.videoId;

		let src = "";
		if (provider === "youtube") {
			src = `https://www.youtube.com/embed/${id}?autoplay=1`;
		}
		if (provider === "vimeo") {
			src = `https://player.vimeo.com/video/${id}?autoplay=1`;
		}
		if (provider === "loom") {
			src = `https://www.loom.com/embed/${id}?autoplay=1`;
		}

		const iframe = document.createElement("iframe");
		iframe.src = src;
		iframe.allow = "autoplay; picture-in-picture";
		iframe.allowFullscreen = true;
		iframe.loading = "lazy";
		target.after(iframe);
	});
};

lazyLoadEmbeds();
