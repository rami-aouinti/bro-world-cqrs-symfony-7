# Storefront themes — phase 1
Marketplace remains the default and preserves existing styling. Luxury and Next are initial visual variants, not complete page redesigns.
Preview a page with ?themePreview=luxury or ?themePreview=next; use marketplace to preview the original. Preview is URL-local and does not publish or persist a theme. Existing query parameters should be retained when adding the preview parameter. The optional storefrontTheme property from the existing shop configuration is supported by the frontend; backend publication and admin UI are future work. Connect routes retain Marketplace. Existing dark mode and commerce providers remain unchanged.
Run tests from frontends: npm test, then npm run build -- --mode shop. 
