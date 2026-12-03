// Reset the viewport and explicitly marked page containers, not nested widgets.
export function resetPageScroll(viewport,root){
  const options={top:0,left:0,behavior:'instant'};
  viewport.scrollTo(options);
  root.querySelectorAll('[data-scroll-container]').forEach(container=>container.scrollTo(options));
}
