/**
 * Tutu Marketplace (totecharm.co) — Customer Storefront Engine v3
 * Author: Member 2 (Front-End Developer — Customer Interface)
 *
 * v3 Upgrades:
 *  - Greyed-out/disabled Proceed to Checkout, Promo Code & Clear Bag when bag is empty
 *  - Opt-in localStorage "Likes" system with Likes drawer, card hearts & catalog filter
 *  - Dynamic, smooth CSS-Grid footer accordions (no random resize jumping on mobile)
 *  - Live TUTU20 bundle progress meter & cross-variant stock protection
 *  - Fixed detail skeleton & customiser overlay clearing
 */

(() => {
  "use strict";

  // Primary live PHP/MySQL endpoint (XAMPP) with automatic static JSON fallback (Live Server / GitHub Pages)
  const API_PRODUCTS_ENDPOINT = "api/products.php";
  const STATIC_PRODUCTS_ENDPOINT = "data/products.json";
  const ITEMS_PER_PAGE = 8;
  const CUSTOM_ADDON_FEE = 4.00;

  const CART_STORAGE_KEY = "tutu_marketplace_cart_v1";
  const PROMO_STORAGE_KEY = "tutu_marketplace_promo_v1";
  const LIKES_OPT_IN_KEY = "tutu_likes_local_optin_v3";
  const LIKES_LOCAL_KEY = "tutu_marketplace_likes_v3";
  const LIKES_SESSION_KEY = "tutu_marketplace_likes_session_v3";
  const PILL_PREV_KEY = "tutu_nav_pill_prev_v2";
  const SCROLL_KEY_PREFIX = "tutu_scroll_pos_v2_";
  const FILTER_SCROLL_KEY = "tutu_filter_pills_scroll_v2";

  const FALLBACK_PRODUCTS = [
  {
    "id": 1,
    "sku": "TUTU-ORI-01",
    "name": "Ori-Asli Cursive Canvas Tote",
    "description": "ToteCharm.co's signature minimalist everyday cotton canvas tote featuring the cursive Tutu emblem. Lightweight, durable, and ready for custom name or Sarawak motif printing.",
    "price": 8.0,
    "stock": 42,
    "category": "Customisable Tote Bags",
    "customisable": true,
    "is_available": true,
    "bestseller": true,
    "rating": 4.9,
    "review_count": 148,
    "sales_count": 320,
    "image": "images/ori-asli.jpg",
    "artisan": "ToteCharm Studio, UNIMAS",
    "accent": "#D92662",
    "motif": "Tutu Cursive",
    "color_images": {
      "#FAF6F0": "images/ori-asli.jpg",
      "#1E1E24": "images/ori-asli-black.jpg",
      "#14533C": "images/ori-asli-emerald.jpg",
      "#FCE7EF": "images/ori-asli-blossom.jpg"
    }
  },
  {
    "id": 2,
    "sku": "TUTU-VAR-02",
    "name": "Vari-Candy Pop-Sarawak Tote",
    "description": "Expressive multi-coloured graphic canvas tote combining bold pop-culture artwork with playful Sarawak cultural icons. Reinforced shoulder straps for daily campus carry.",
    "price": 12.0,
    "stock": 28,
    "category": "Customisable Tote Bags",
    "customisable": true,
    "is_available": true,
    "bestseller": true,
    "rating": 4.9,
    "review_count": 116,
    "sales_count": 265,
    "image": "images/vari-candy.jpg",
    "artisan": "ToteCharm Studio, UNIMAS",
    "accent": "#14533C",
    "motif": "Vari-Candy"
  },
  {
    "id": 3,
    "sku": "TUTU-CUS-03",
    "name": "Pua Kumbu Monogram Custom Tote",
    "description": "Heavyweight 12oz unbleached cotton carryall framed with a woven Pua Kumbu geometric hem. Add your custom name or student society title in archival ink.",
    "price": 16.5,
    "stock": 19,
    "category": "Customisable Tote Bags",
    "customisable": true,
    "is_available": true,
    "bestseller": true,
    "rating": 4.8,
    "review_count": 74,
    "sales_count": 175,
    "image": "images/monogram.jpg",
    "artisan": "Dayak Motif Collective, Kuching",
    "accent": "#C25934",
    "motif": "Pua Kumbu"
  },
  {
    "id": 4,
    "sku": "TUTU-CUS-04",
    "name": "Kenyalang Crest Custom Study Tote",
    "description": "Gusseted A4 laptop-friendly canvas tote featuring a minimalist Rhinoceros Hornbill line crest with space for personalised text underneath.",
    "price": 15.0,
    "stock": 14,
    "category": "Customisable Tote Bags",
    "customisable": true,
    "is_available": true,
    "bestseller": false,
    "rating": 4.7,
    "review_count": 43,
    "sales_count": 96,
    "image": "images/crest.jpg",
    "artisan": "Samarahan Print Lab",
    "accent": "#14533C",
    "motif": "Kenyalang"
  },
  {
    "id": 5,
    "sku": "TUTU-CUS-05",
    "name": "Noir Matte Custom Zip Tote",
    "description": "Jet-black 14oz canvas tote with top zip closure and inner pocket. Customisable in metallic gold or berry-pink lettering for a sleek studio look.",
    "price": 18.0,
    "stock": 4,
    "category": "Customisable Tote Bags",
    "customisable": true,
    "is_available": true,
    "bestseller": false,
    "rating": 4.8,
    "review_count": 51,
    "sales_count": 112,
    "image": "images/noir.jpg",
    "artisan": "ToteCharm Studio, UNIMAS",
    "accent": "#1C1917",
    "motif": "Noir Gold"
  },
  {
    "id": 6,
    "sku": "SRW-TOT-06",
    "name": "Kenyalang Sovereign Heritage Tote",
    "description": "Screen-printed illustration of Sarawak's majestic Rhinoceros Hornbill perched over rainforest ferns, crafted by an independent Kuching illustrator.",
    "price": 19.9,
    "stock": 22,
    "category": "Sarawak-Inspired Tote Bags",
    "customisable": false,
    "is_available": true,
    "bestseller": true,
    "rating": 4.9,
    "review_count": 92,
    "sales_count": 214,
    "image": "images/kenyalang-tote.jpg",
    "artisan": "Lina Wong Illustration, Kuching",
    "accent": "#14533C",
    "motif": "Hornbill Art"
  },
  {
    "id": 7,
    "sku": "SRW-TOT-07",
    "name": "Pua Kumbu Crimson Ikat Shopper",
    "description": "Inspired by traditional Iban ceremonial textiles, this deep terracotta and ochre patterned canvas bag celebrates ancestral Sarawakian weaving geometry.",
    "price": 22.0,
    "stock": 15,
    "category": "Sarawak-Inspired Tote Bags",
    "customisable": false,
    "is_available": true,
    "bestseller": true,
    "rating": 4.8,
    "review_count": 68,
    "sales_count": 158,
    "image": "images/pua-kumbu.jpg",
    "artisan": "Kapit Heritage Studio",
    "accent": "#C25934",
    "motif": "Ikat Weave"
  },
  {
    "id": 8,
    "sku": "SRW-TOT-08",
    "name": "Kuching Waterfront Dusk Tote",
    "description": "Architectural line-art print capturing the Darul Hana Bridge, Astana, and Sarawak River sampans at sunset on warm ecru cotton.",
    "price": 18.5,
    "stock": 17,
    "category": "Sarawak-Inspired Tote Bags",
    "customisable": false,
    "is_available": true,
    "bestseller": false,
    "rating": 4.7,
    "review_count": 39,
    "sales_count": 88,
    "image": "images/waterfront.jpg",
    "artisan": "Main Bazaar Sketchers",
    "accent": "#D92662",
    "motif": "Waterfront"
  },
  {
    "id": 9,
    "sku": "SRW-TOT-09",
    "name": "Mount Santubong Mist Canvas Bag",
    "description": "Botanical and coastal folklore print depicting Gunung Santubong shrouded in morning clouds with native pitcher plants along the base.",
    "price": 20.0,
    "stock": 11,
    "category": "Sarawak-Inspired Tote Bags",
    "customisable": false,
    "is_available": true,
    "bestseller": false,
    "rating": 4.6,
    "review_count": 29,
    "sales_count": 74,
    "image": "images/santubong.jpg",
    "artisan": "Damai Coastal Crafts",
    "accent": "#14533C",
    "motif": "Santubong"
  },
  {
    "id": 10,
    "sku": "SRW-TOT-10",
    "name": "Sarawak Laksa & Kolo Mee Foodie Tote",
    "description": "Playful hand-drawn culinary tribute to Kuching's beloved breakfast bowls\u2014complete with lime, sambal, and chopsticks motifs.",
    "price": 16.0,
    "stock": 0,
    "category": "Sarawak-Inspired Tote Bags",
    "customisable": false,
    "is_available": false,
    "bestseller": false,
    "rating": 4.8,
    "review_count": 57,
    "sales_count": 134,
    "image": "images/laksa.jpg",
    "artisan": "Borneo Doodles, Kuching",
    "accent": "#C25934",
    "motif": "Sarawak Laksa"
  },
  {
    "id": 11,
    "sku": "ACC-SRW-11",
    "name": "Orang Ulu Seed-Bead Lanyard",
    "description": "Hand-strung glass seed-bead lanyard featuring traditional Kayan-Kenyah spiral motifs in emerald, ochre, and crimson with a brass swivel clasp.",
    "price": 14.5,
    "stock": 18,
    "category": "Locally Designed Accessories",
    "customisable": false,
    "is_available": true,
    "bestseller": true,
    "rating": 4.9,
    "review_count": 83,
    "sales_count": 190,
    "image": "images/bead-lanyard.jpg",
    "artisan": "Miri Highland Beadwork",
    "accent": "#B8860B",
    "motif": "Seed Beads"
  },
  {
    "id": 12,
    "sku": "ACC-SRW-12",
    "name": "Kenyalang & Rafflesia Enamel Pin Duo",
    "description": "Hard-enamel gold-plated lapel and tote pins featuring the Sarawak Hornbill and Borneo Rafflesia bloom with secure rubber clutches.",
    "price": 9.5,
    "stock": 35,
    "category": "Locally Designed Accessories",
    "customisable": false,
    "is_available": true,
    "bestseller": false,
    "rating": 4.7,
    "review_count": 46,
    "sales_count": 118,
    "image": "images/enamel.jpg",
    "artisan": "ToteCharm Studio, UNIMAS",
    "accent": "#D92662",
    "motif": "Enamel Pins"
  },
  {
    "id": 13,
    "sku": "ACC-SRW-13",
    "name": "Borneo Culture Matte Sticker Pack (8 pcs)",
    "description": "Weatherproof die-cut vinyl stickers illustrating Sarawak pepper vines, hornbills, sampans, and local Sarawakian phrases for laptops and tumblers.",
    "price": 5.0,
    "stock": 60,
    "category": "Locally Designed Accessories",
    "customisable": false,
    "is_available": true,
    "bestseller": true,
    "rating": 4.8,
    "review_count": 104,
    "sales_count": 240,
    "image": "images/sticker.jpg",
    "artisan": "UNIMAS Art Guild",
    "accent": "#14533C",
    "motif": "Sticker Pack"
  },
  {
    "id": 14,
    "sku": "ACC-SRW-14",
    "name": "Mini Pua Kumbu Zip Coin Pouch",
    "description": "Compact lined canvas pouch printed with Iban woven motifs\u2014ideal for student matric cards, earbuds, and loose change.",
    "price": 7.5,
    "stock": 26,
    "category": "Locally Designed Accessories",
    "customisable": false,
    "is_available": true,
    "bestseller": false,
    "rating": 4.6,
    "review_count": 31,
    "sales_count": 82,
    "image": "images/pouch.jpg",
    "artisan": "Sibu Textile Makers",
    "accent": "#C25934",
    "motif": "Coin Pouch"
  },
  {
    "id": 15,
    "sku": "ACC-SRW-15",
    "name": "Woven Bemban Tassel Bag Charm",
    "description": "Hand-braided natural reed tassel accented with wooden beads to clip onto your Ori-Asli or Vari-Candy tote handle.",
    "price": 6.5,
    "stock": 24,
    "category": "Locally Designed Accessories",
    "customisable": false,
    "is_available": true,
    "bestseller": false,
    "rating": 4.7,
    "review_count": 27,
    "sales_count": 69,
    "image": "images/charm.jpg",
    "artisan": "Serian Craft Women",
    "accent": "#B8860B",
    "motif": "Bag Charm"
  },
  {
    "id": 16,
    "sku": "HND-SRW-16",
    "name": "Penan Handwoven Rattan Bangle",
    "description": "Finely plaited natural rattan wrist bangle dyed with traditional jungle root pigments by Penan artisans from Ulu Baram.",
    "price": 15.0,
    "stock": 13,
    "category": "Sarawak Handicrafts",
    "customisable": false,
    "is_available": true,
    "bestseller": true,
    "rating": 5.0,
    "review_count": 64,
    "sales_count": 182,
    "image": "images/rattan.jpg",
    "artisan": "Baram Penan Artisans",
    "accent": "#B8860B",
    "motif": "Rattan Weave"
  },
  {
    "id": 17,
    "sku": "HND-SRW-17",
    "name": "Bidayuh Bamboo Keepsake Box",
    "description": "Hand-etched split-bamboo trinket box sealed with natural beeswax, showcasing traditional Bidayuh geometric border carvings.",
    "price": 24.0,
    "stock": 9,
    "category": "Sarawak Handicrafts",
    "customisable": false,
    "is_available": true,
    "bestseller": false,
    "rating": 4.8,
    "review_count": 33,
    "sales_count": 77,
    "image": "images/box.jpg",
    "artisan": "Bau Bamboo Workshop",
    "accent": "#14533C",
    "motif": "Bamboo Craft"
  },
  {
    "id": 18,
    "sku": "HND-SRW-18",
    "name": "Sarawak Pepperwood Coaster Set (4 pcs)",
    "description": "Sustainably harvested Sarawakian hardwood coasters laser-engraved with four distinct Borneo tribal shield emblems.",
    "price": 21.5,
    "stock": 16,
    "category": "Sarawak Handicrafts",
    "customisable": false,
    "is_available": true,
    "bestseller": false,
    "rating": 4.9,
    "review_count": 41,
    "sales_count": 105,
    "image": "images/coaster.jpg",
    "artisan": "Betong Woodcraft Co-op",
    "accent": "#C25934",
    "motif": "Wood Coasters"
  },
  {
    "id": 19,
    "sku": "HND-SRW-19",
    "name": "Hand-Carved Kenyalang Wood Keychain",
    "description": "Miniature alstonia wood hornbill figurine hand-painted in traditional red, black, and ivory tones by Sarawakian woodcarvers.",
    "price": 12.5,
    "stock": 3,
    "category": "Sarawak Handicrafts",
    "customisable": false,
    "is_available": true,
    "bestseller": false,
    "rating": 4.8,
    "review_count": 22,
    "sales_count": 64,
    "image": "images/keychain.jpg",
    "artisan": "Sri Aman Carvers",
    "accent": "#D92662",
    "motif": "Wood Hornbill"
  },
  {
    "id": 20,
    "sku": "HND-SRW-20",
    "name": "Iban Bemban Woven Page Bookmark",
    "description": "Delicate hand-plaited bemban reed bookmark finished with a cotton thread tassel, celebrating Sarawak's living basketry heritage.",
    "price": 8.5,
    "stock": 31,
    "category": "Sarawak Handicrafts",
    "customisable": false,
    "is_available": true,
    "bestseller": false,
    "rating": 4.7,
    "review_count": 37,
    "sales_count": 91,
    "image": "images/bookmark.jpg",
    "artisan": "Saratok Reed Weavers",
    "accent": "#14533C",
    "motif": "Reed Bookmark"
  }
];

  const state = {
    allProducts: [],
    query: "",
    category: "all",
    minPrice: null,
    maxPrice: null,
    inStockOnly: false,
    customisableOnly: false,
    bestsellersOnly: false,
    likedOnly: false,
    sort: "bestsellers",
    page: 1,
    cart: loadCart(),
    promoCode: localStorage.getItem(PROMO_STORAGE_KEY) || "",
    likesPersistOptIn: localStorage.getItem(LIKES_OPT_IN_KEY) === "true",
    likes: [],
    undoSnapshot: null,
    undoType: null // "cart" | "likes" | "optin"
  };

  state.likes = loadLikes();

  /* ========================================================================
     1. Likes Storage Layer (Opt-in localStorage vs Session-only)
     ======================================================================== */
  function loadLikes() {
    try {
      const store = state.likesPersistOptIn ? localStorage : sessionStorage;
      const key = state.likesPersistOptIn ? LIKES_LOCAL_KEY : LIKES_SESSION_KEY;
      const raw = store.getItem(key);
      const parsed = raw ? JSON.parse(raw) : [];
      return Array.isArray(parsed) ? parsed.map(Number).filter(Boolean) : [];
    } catch (_) {
      return [];
    }
  }

  function saveLikes() {
    try {
      if (state.likesPersistOptIn) {
        localStorage.setItem(LIKES_OPT_IN_KEY, "true");
        localStorage.setItem(LIKES_LOCAL_KEY, JSON.stringify(state.likes));
        sessionStorage.removeItem(LIKES_SESSION_KEY);
      } else {
        localStorage.setItem(LIKES_OPT_IN_KEY, "false");
        localStorage.removeItem(LIKES_LOCAL_KEY);
        sessionStorage.setItem(LIKES_SESSION_KEY, JSON.stringify(state.likes));
      }
    } catch (_) {}
    syncLikeButtonsInDom();
    renderLikesDrawer();
  }

  function isProductLiked(productId) {
    return state.likes.includes(Number(productId));
  }

  function toggleProductLike(productId) {
    const id = Number(productId);
    const catalog = state.allProducts.length ? state.allProducts : FALLBACK_PRODUCTS;
    const product = catalog.find((p) => p.id === id);
    const label = product ? product.name : "Craft";

    if (isProductLiked(id)) {
      state.undoSnapshot = [...state.likes];
      state.undoType = "likes";
      state.likes = state.likes.filter((x) => x !== id);
      saveLikes();
      showToast(`Removed "${label}" from Likes`, "Undo");
    } else {
      state.likes.unshift(id);
      saveLikes();
      if (!state.likesPersistOptIn) {
        state.undoType = "optin";
        showToast(`Saved "${label}" to Likes (session only)`, "Save on device");
      } else {
        showToast(`Added "${label}" to Likes`);
      }
    }

    // If currently filtering catalog by "My Likes only", refresh grid
    if (document.body.dataset.page === "products" && state.likedOnly) {
      document.dispatchEvent(new CustomEvent("tutu:likes-changed"));
    }
  }

  function setLikesPersistOptIn(enabled) {
    state.likesPersistOptIn = Boolean(enabled);
    saveLikes();
    if (state.likesPersistOptIn) {
      showToast("Likes will now be saved in local storage on this device.");
    } else {
      showToast("Local storage cleared — Likes are now session-only.");
    }
  }

  function syncLikeButtonsInDom() {
    const badge = document.getElementById("likesBadge");
    const trigger = document.getElementById("likesOpenBtn");
    if (badge) badge.textContent = String(state.likes.length);
    if (trigger) trigger.classList.toggle("has-likes", state.likes.length > 0);

    document.querySelectorAll(".card-like-btn[data-like-id]").forEach((btn) => {
      const liked = isProductLiked(btn.dataset.likeId);
      btn.classList.toggle("is-liked", liked);
      btn.setAttribute("aria-pressed", String(liked));
      btn.setAttribute("aria-label", liked ? "Remove from Likes" : "Add to Likes");
    });

    const detailLikeBtn = document.getElementById("detailLikeBtn");
    const detailLikeText = document.getElementById("detailLikeText");
    if (detailLikeBtn && detailLikeBtn.dataset.likeId) {
      const liked = isProductLiked(detailLikeBtn.dataset.likeId);
      detailLikeBtn.classList.toggle("is-liked", liked);
      detailLikeBtn.setAttribute("aria-pressed", String(liked));
      if (detailLikeText) detailLikeText.textContent = liked ? "Liked" : "Like";
    }
  }

  function renderLikesDrawer() {
    const container = document.getElementById("likesItemsContainer");
    const toggle = document.getElementById("likesPersistToggle");
    const hint = document.getElementById("likesStorageHint");
    const clearBtn = document.getElementById("clearLikesBtn");
    const filterLink = document.getElementById("viewLikesCatalogBtn");

    if (toggle) toggle.checked = state.likesPersistOptIn;
    if (hint) {
      hint.textContent = state.likesPersistOptIn
        ? "Saved in local storage — stays across browser restarts"
        : "Session only — toggle on to keep Likes in local storage";
    }

    if (!container) return;

    const catalog = state.allProducts.length ? state.allProducts : FALLBACK_PRODUCTS;
    const likedProducts = state.likes
      .map((id) => catalog.find((p) => p.id === id))
      .filter(Boolean);

    const hasLikes = likedProducts.length > 0;
    if (clearBtn) clearBtn.disabled = !hasLikes;
    if (filterLink) {
      filterLink.classList.toggle("is-disabled", !hasLikes);
      filterLink.setAttribute("aria-disabled", String(!hasLikes));
      filterLink.tabIndex = hasLikes ? 0 : -1;
    }

    if (!hasLikes) {
      container.innerHTML = `
        <div class="empty-state">
          <h3>No Likes yet</h3>
          <p>Tap the heart on any tote or Sarawak handicraft to save it here.</p>
          <a href="products.html" class="btn btn-primary btn-sm">Explore Crafts</a>
        </div>
      `;
      return;
    }

    container.innerHTML = likedProducts
      .map((p) => {
        const inStock = Number(p.stock) > 0 && p.is_available;
        const fallbackSvg = buildCraftArtworkDataUri(p);
        const imgSrc = (p.image && p.image.trim() !== "") ? p.image.trim() : fallbackSvg;
        return `
          <div class="like-item">
            <a href="product-detail.html?id=${p.id}">
              <img src="${imgSrc}" data-fallback-src="${fallbackSvg}" alt="${escapeHtml(p.name)}" class="cart-item-thumb">
            </a>
            <div class="cart-item-main">
              <div class="cart-item-info">
                <strong><a href="product-detail.html?id=${p.id}">${escapeHtml(p.name)}</a></strong>
                <span class="cart-item-meta">${escapeHtml(p.category)}</span>
                <span class="cart-item-price">${formatRM(p.price)} &bull; ${inStock ? `${p.stock} in stock` : "Out of Stock"}</span>
              </div>
              <div class="cart-item-bar">
                <button type="button" class="btn btn-primary btn-sm quick-add-btn" data-product-id="${p.id}" ${!inStock ? "disabled" : ""}>+ Bag</button>
                <button type="button" class="remove-action-btn" data-unlike-id="${p.id}">Remove</button>
              </div>
            </div>
          </div>
        `;
      })
      .join("");
    hydrateSmartImages(container);
  }

  /* ========================================================================
     2. Hybrid Image & Text-First Craft Artwork Helpers
     ======================================================================== */
  function buildCraftArtworkDataUri(product, baseFill = "#FAF6F0", customLabel = "") {
    const isTote = product.category.toLowerCase().includes("tote");
    const accent = product.accent || "#D92662";
    const safeTitle = escapeXml((customLabel || product.motif || product.name).slice(0, 22));
    const safeSku = escapeXml(product.sku);

    let graphicMarkup = "";
    if (isTote) {
      graphicMarkup = `
        <path d="M118 92 V56 C118 36 202 36 202 56 V92" fill="none" stroke="#14533C" stroke-width="9" stroke-linecap="round"/>
        <rect x="78" y="86" width="164" height="172" rx="12" fill="${baseFill}" stroke="#1C1917" stroke-width="2.5"/>
        <rect x="80" y="216" width="160" height="20" fill="${accent}"/>
        <path d="M88 226 L104 219 L120 226 L136 219 L152 226 L168 219 L184 226 L200 219 L216 226 L232 219" fill="none" stroke="#F4C95D" stroke-width="2"/>
        <circle cx="160" cy="150" r="38" fill="#FFFDF9" stroke="${accent}" stroke-width="2"/>
        <text x="160" y="154" text-anchor="middle" font-family="Georgia, serif" font-style="italic" font-weight="bold" font-size="14" fill="${accent}">${safeTitle}</text>
      `;
    } else {
      graphicMarkup = `
        <circle cx="160" cy="148" r="82" fill="#F2EAE0" stroke="${accent}" stroke-width="2.5" stroke-dasharray="6 4"/>
        <polygon points="160,84 214,148 160,212 106,148" fill="#FFFDF9" stroke="#14533C" stroke-width="2.5"/>
        <circle cx="160" cy="148" r="28" fill="${accent}"/>
        <text x="160" y="248" text-anchor="middle" font-family="monospace" font-weight="bold" font-size="13" fill="#1C1917">${safeTitle}</text>
      `;
    }

    const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 280" width="320" height="280">
      <rect width="320" height="280" rx="14" fill="#FAF6F0"/>
      ${graphicMarkup}
      <text x="160" y="270" text-anchor="middle" font-family="monospace" font-size="9" fill="#78716C">${safeSku}</text>
    </svg>`;

    return "data:image/svg+xml;charset=UTF-8," + encodeURIComponent(svg);
  }

  function escapeXml(str) {
    return String(str)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&apos;");
  }

  function escapeHtml(str) {
    const div = document.createElement("div");
    div.textContent = String(str);
    return div.innerHTML;
  }

  function formatRM(amount) {
    return "RM " + Number(amount).toFixed(2);
  }

  function renderStarRatingHtml(rating = 4.8, count = 24) {
    const fullStars = Math.round(Number(rating));
    const filled = "★".repeat(Math.min(5, Math.max(1, fullStars)));
    const empty = "☆".repeat(5 - Math.min(5, Math.max(1, fullStars)));
    return `
      <div class="rating-row" aria-label="Rated ${Number(rating).toFixed(1)} out of 5 from ${count} reviews">
        <span class="stars-glyph" aria-hidden="true">${filled}${empty}</span>
        <span class="rating-score">${Number(rating).toFixed(1)}</span>
        <span class="rating-count">(${count})</span>
      </div>
    `;
  }

  function hydrateSmartImages(root = document) {
    root.querySelectorAll("img[data-fallback-src]").forEach((img) => {
      const markLoaded = () => img.classList.add("is-loaded");
      img.addEventListener("load", markLoaded, { once: true });
      img.addEventListener("error", () => {
        const fallback = img.dataset.fallbackSrc;
        if (fallback && img.src !== fallback) {
          img.classList.remove("is-custom-photo");
          img.src = fallback;
        }
        markLoaded();
      }, { once: true });
      if (img.complete && img.naturalWidth > 0) {
        markLoaded();
      }
    });
  }

  /* ========================================================================
     3. Tap Pill Glide Navigation (ease-in-out + Cross-Page Glide)
     ======================================================================== */
  function initNavPillGlide() {
    const navList = document.getElementById("navList");
    const pill = document.getElementById("navPillGlide");
    if (!navList || !pill) return;

    const links = Array.from(navList.querySelectorAll(".nav-link"));
    const activeLink = navList.querySelector(".nav-link.active") || links[0];

    function getMetrics(el) {
      const listRect = navList.getBoundingClientRect();
      const elRect = el.getBoundingClientRect();
      return {
        left: Math.round(elRect.left - listRect.left),
        width: Math.round(elRect.width)
      };
    }

    function movePill(el, instant = false) {
      if (!el || window.innerWidth <= 768) return;
      const { left, width } = getMetrics(el);
      if (instant) {
        pill.style.transition = "none";
      }
      pill.style.transform = `translate3d(${left}px, 0, 0)`;
      pill.style.width = `${width}px`;
      pill.style.opacity = "1";
      if (instant) {
        void pill.offsetWidth;
        pill.style.transition = "";
      }
    }

    let prevMetrics = null;
    try {
      const raw = sessionStorage.getItem(PILL_PREV_KEY);
      if (raw) prevMetrics = JSON.parse(raw);
    } catch (_) {}

    if (activeLink && window.innerWidth > 768) {
      if (prevMetrics && typeof prevMetrics.left === "number" && typeof prevMetrics.width === "number") {
        pill.style.transition = "none";
        pill.style.transform = `translate3d(${prevMetrics.left}px, 0, 0)`;
        pill.style.width = `${prevMetrics.width}px`;
        pill.style.opacity = "1";
        void pill.offsetWidth;
        pill.style.transition = "";
        requestAnimationFrame(() => movePill(activeLink, false));
      } else {
        movePill(activeLink, true);
      }
    }

    links.forEach((link) => {
      link.addEventListener("pointerenter", () => movePill(link, false));
      link.addEventListener("focus", () => movePill(link, false));
      link.addEventListener("click", (e) => {
        const targetHref = link.getAttribute("href");
        if (!targetHref) return;
        const currentMetrics = getMetrics(activeLink);
        try {
          sessionStorage.setItem(PILL_PREV_KEY, JSON.stringify(currentMetrics));
        } catch (_) {}

        if (link !== activeLink && window.innerWidth > 768 && !e.metaKey && !e.ctrlKey) {
          e.preventDefault();
          links.forEach((l) => l.classList.remove("active"));
          link.classList.add("active");
          movePill(link, false);
          saveCurrentScrollPosition();
          setTimeout(() => {
            window.location.href = targetHref;
          }, 240);
        } else {
          saveCurrentScrollPosition();
        }
      });
    });

    navList.addEventListener("pointerleave", () => {
      if (activeLink) movePill(activeLink, false);
    });

    window.addEventListener("resize", () => {
      if (activeLink) movePill(activeLink, true);
      syncHeaderOffsetVar();
    });
  }

  /* ========================================================================
     4. Dynamic Footer Accordions (Zero Mobile Resize Jump)
     ======================================================================== */
  function initFooterAccordions() {
    const accordions = Array.from(document.querySelectorAll(".footer-accordion"));
    if (!accordions.length) return;

    const mq = window.matchMedia("(max-width: 768px)");
    const userToggled = new Set();

    function setSectionState(acc, isOpen) {
      const btn = acc.querySelector(".footer-accordion-trigger");
      acc.classList.toggle("is-open", isOpen);
      if (btn) btn.setAttribute("aria-expanded", String(isOpen));
    }

    // Initial state: expanded on desktop/tablet, neatly collapsed on mobile
    function applyBreakpointDefault(isMobile) {
      accordions.forEach((acc) => {
        const key = acc.dataset.footerSection;
        if (!userToggled.has(key)) {
          setSectionState(acc, !isMobile);
        }
      });
    }

    applyBreakpointDefault(mq.matches);

    // Only react when ACTUALLY crossing the 768px breakpoint (ignores mobile scroll bar resize)
    const handleBreakpointChange = (e) => {
      userToggled.clear();
      applyBreakpointDefault(e.matches);
    };
    if (typeof mq.addEventListener === "function") {
      mq.addEventListener("change", handleBreakpointChange);
    } else if (typeof mq.addListener === "function") {
      mq.addListener(handleBreakpointChange);
    }

    accordions.forEach((acc) => {
      const btn = acc.querySelector(".footer-accordion-trigger");
      if (!btn) return;
      btn.addEventListener("click", () => {
        const key = acc.dataset.footerSection;
        userToggled.add(key);
        const nextOpen = !acc.classList.contains("is-open");
        setSectionState(acc, nextOpen);
      });
    });
  }

  /* ========================================================================
     5. Sticky Header String & Scroll Position Preservation
     ======================================================================== */
  function syncHeaderOffsetVar() {
    const header = document.getElementById("siteHeader");
    if (!header) return;
    document.documentElement.style.setProperty("--header-offset", `${Math.round(header.offsetHeight)}px`);
  }

  function setStickyHeaderString(text) {
    const el = document.getElementById("stickyStringText");
    if (!el || el.textContent === text) return;
    el.classList.add("is-updating");
    setTimeout(() => {
      el.textContent = text;
      el.classList.remove("is-updating");
    }, 110);
  }

  function initStickyHeaderBehavior() {
    const header = document.getElementById("siteHeader");
    syncHeaderOffsetVar();

    let scrollSaveTimer = null;
    const sections = Array.from(document.querySelectorAll("section[data-sticky-label]"));

    window.addEventListener("scroll", () => {
      if (header) {
        header.classList.toggle("is-scrolled", window.scrollY > 12);
      }

      if (sections.length) {
        const offset = (header ? header.offsetHeight : 100) + 60;
        let currentLabel = sections[0].dataset.stickyLabel;
        for (const sec of sections) {
          if (window.scrollY + offset >= sec.offsetTop) {
            currentLabel = sec.dataset.stickyLabel;
          }
        }
        setStickyHeaderString(currentLabel);
      }

      clearTimeout(scrollSaveTimer);
      scrollSaveTimer = setTimeout(saveCurrentScrollPosition, 160);
    }, { passive: true });

    window.addEventListener("pagehide", saveCurrentScrollPosition);
  }

  function getScrollStorageKey() {
    return SCROLL_KEY_PREFIX + (document.body.dataset.page || "page") + "_" + window.location.search;
  }

  function saveCurrentScrollPosition() {
    try {
      sessionStorage.setItem(getScrollStorageKey(), String(Math.round(window.scrollY)));
    } catch (_) {}
  }

  function restoreScrollPositionIfSaved() {
    try {
      const saved = Number(sessionStorage.getItem(getScrollStorageKey()));
      if (saved > 40) {
        requestAnimationFrame(() => {
          window.scrollTo({ top: saved, behavior: "auto" });
        });
      }
    } catch (_) {}
  }

  /* ========================================================================
     6. Fetch / AJAX Data Layer & Skeleton Templates
     ======================================================================== */
  // Merge live MySQL product rows with front-end presentation metadata 
  function normalizeProductRecord(raw) {
    const fallbackMatch =
      FALLBACK_PRODUCTS.find((f) => Number(f.id) === Number(raw.id)) ||
      FALLBACK_PRODUCTS.find((f) => f.name.toLowerCase() === String(raw.name || "").toLowerCase()) ||
      {};

    const stock = raw.stock !== undefined ? Number(raw.stock) : Number(fallbackMatch.stock || 0);
    const salesFromDb = Number(raw.sales_count || 0);
    const VARIANT_IMAGES_BY_ID = {
  1: {
    "#FAF6F0": "images/ori-asli.jpg",
    "#1E1E24": "images/oriblack.jpg",
    "#14533C": "images/origreen.jpg",
    "#FCE7EF": "images/oripink.jpg"
  }
};

    return {
      ...fallbackMatch,
      ...raw,
      id: Number(raw.id),
      price: Number(raw.price),
      stock,
      customisable: Boolean(raw.customisable),
      is_available: raw.is_available !== undefined ? Boolean(raw.is_available) : stock > 0,
      image: (raw.image && String(raw.image).trim() !== "") ? String(raw.image).trim() : (fallbackMatch.image || ""),
      color_images: raw.color_images || VARIANT_IMAGES_BY_ID[Number(raw.id)] || fallbackMatch.color_images || null,
      rating: raw.rating !== undefined ? Number(raw.rating) : (fallbackMatch.rating || 4.8),
      review_count: raw.review_count !== undefined ? Number(raw.review_count) : (fallbackMatch.review_count || 24),
      bestseller: raw.bestseller !== undefined ? Boolean(raw.bestseller) : (salesFromDb >= 15 || Boolean(fallbackMatch.bestseller)),
      sales_count: salesFromDb > 0 ? salesFromDb : (fallbackMatch.sales_count || 0),
      variants: Array.isArray(raw.variants) ? raw.variants : [],
      default_variant_id: raw.default_variant_id || (Array.isArray(raw.variants) && raw.variants[0] ? raw.variants[0].variant_id : null)
    };
  }

  async function tryFetchJson(endpointPath, params = {}) {
    const url = new URL(endpointPath, window.location.href);
    Object.entries(params).forEach(([key, val]) => {
      if (val !== null && val !== "" && val !== "all" && val !== false) {
        url.searchParams.set(key, String(val));
      }
    });

    const response = await fetch(url.toString(), {
      headers: { "Accept": "application/json" }
    });
    if (!response.ok) {
      throw new Error(`HTTP ${response.status}: ${response.statusText}`);
    }
    const contentType = (response.headers.get("content-type") || "").toLowerCase();
    const rawText = await response.text();
    if (!contentType.includes("json") && rawText.trim().startsWith("<?php")) {
      throw new Error("PHP runtime not active on this server.");
    }
    const payload = JSON.parse(rawText);
    const list = Array.isArray(payload) ? payload : (payload.products || []);
    return list.map(normalizeProductRecord);
  }

  async function fetchCatalogFromEndpoint(params = {}) {
    if (window.location.protocol === "file:") {
      return FALLBACK_PRODUCTS.map(normalizeProductRecord);
    }

    // 1. Try live PHP/MySQL API first (XAMPP / Production)
    try {
      const dbProducts = await tryFetchJson(API_PRODUCTS_ENDPOINT, params);
      if (dbProducts.length > 0 || (params.q || (params.category && params.category !== "all"))) {
        return dbProducts;
      }
    } catch (_) {
      // PHP not running (e.g. VS Code Live Server) — fall through cleanly to static JSON
    }

    // 2. Fallback to local JSON catalog
    return await tryFetchJson(STATIC_PRODUCTS_ENDPOINT, params);
  }

  function renderSkeletonCards(count = 4, asSlides = false) {
    let html = "";
    for (let i = 0; i < count; i++) {
      const card = `
        <div class="skeleton-card" aria-hidden="true">
          <div class="skeleton-media"></div>
          <div class="skeleton-body">
            <div class="skeleton-line short"></div>
            <div class="skeleton-line title"></div>
            <div class="skeleton-line medium"></div>
            <div class="skeleton-line full"></div>
          </div>
        </div>
      `;
      html += asSlides ? `<div class="depth-slide${i === 0 ? " is-active" : ""}">${card}</div>` : card;
    }
    return html;
  }

  function applyClientFilterAndSort(products) {
    let filtered = [...products];

    if (state.query.trim() !== "") {
      const q = state.query.trim().toLowerCase();
      filtered = filtered.filter((p) =>
        p.name.toLowerCase().includes(q) ||
        p.description.toLowerCase().includes(q) ||
        p.category.toLowerCase().includes(q) ||
        (p.artisan && p.artisan.toLowerCase().includes(q)) ||
        p.sku.toLowerCase().includes(q)
      );
    }

    if (state.category && state.category !== "all") {
      filtered = filtered.filter((p) => p.category === state.category);
    }

    if (state.minPrice !== null && !Number.isNaN(state.minPrice)) {
      filtered = filtered.filter((p) => Number(p.price) >= state.minPrice);
    }

    if (state.maxPrice !== null && !Number.isNaN(state.maxPrice)) {
      filtered = filtered.filter((p) => Number(p.price) <= state.maxPrice);
    }

    if (state.inStockOnly) {
      filtered = filtered.filter((p) => Number(p.stock) > 0 && p.is_available);
    }

    if (state.customisableOnly) {
      filtered = filtered.filter((p) => Boolean(p.customisable));
    }

    if (state.bestsellersOnly) {
      filtered = filtered.filter((p) => Boolean(p.bestseller));
    }

    if (state.likedOnly) {
      filtered = filtered.filter((p) => isProductLiked(p.id));
    }

    switch (state.sort) {
      case "bestsellers":
        filtered.sort((a, b) => (Number(Boolean(b.bestseller)) - Number(Boolean(a.bestseller))) || ((b.sales_count || 0) - (a.sales_count || 0)));
        break;
      case "rating-desc":
        filtered.sort((a, b) => (b.rating || 0) - (a.rating || 0) || (b.review_count || 0) - (a.review_count || 0));
        break;
      case "price-asc":
        filtered.sort((a, b) => a.price - b.price);
        break;
      case "price-desc":
        filtered.sort((a, b) => b.price - a.price);
        break;
      case "name-asc":
        filtered.sort((a, b) => a.name.localeCompare(b.name));
        break;
      case "stock-desc":
        filtered.sort((a, b) => b.stock - a.stock);
        break;
      default:
        filtered.sort((a, b) => (b.sales_count || 0) - (a.sales_count || 0));
    }

    return filtered;
  }

  /* ========================================================================
     7. Product Card Component (Likes Heart, Bestseller, Star Rating, Hybrid Media)
     ======================================================================== */
  function createProductCardHtml(product, staggerIdx = 0) {
    const inStock = Number(product.stock) > 0 && product.is_available;
    const isLowStock = inStock && Number(product.stock) <= 5;
    const fallbackSvg = buildCraftArtworkDataUri(product);
    const hasCustomPhoto = Boolean(product.image && product.image.trim() !== "");
    const imgSrc = hasCustomPhoto ? product.image.trim() : fallbackSvg;
    const liked = isProductLiked(product.id);

    let stockBadge = "";
    if (!inStock) {
      stockBadge = `<span class="badge-pill badge-out">Out of Stock</span>`;
    } else if (isLowStock) {
      stockBadge = `<span class="badge-pill badge-low">Only ${product.stock} left</span>`;
    }

    const bestsellerBadge = product.bestseller
      ? `<span class="badge-pill badge-bestseller">&#9733; Best Seller</span>`
      : "";
    const customBadge = product.customisable
      ? `<span class="badge-pill badge-custom">Customisable</span>`
      : "";

    const delayMs = Math.min(staggerIdx * 35, 210);

    return `
      <article class="product-card card-reflow-enter" data-product-id="${product.id}" style="animation-delay:${delayMs}ms">
        <div class="card-media-wrap">
          <button
            type="button"
            class="card-like-btn${liked ? " is-liked" : ""}"
            data-like-id="${product.id}"
            aria-pressed="${liked}"
            aria-label="${liked ? "Remove from Likes" : "Add to Likes"}"
          >
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
            </svg>
          </button>

          <a href="product-detail.html?id=${product.id}" class="card-media" aria-label="View ${escapeHtml(product.name)}">
            <div class="media-text-placeholder" aria-hidden="true">
              <strong>${escapeHtml(product.motif || product.name)}</strong>
              <span>${escapeHtml(product.sku)}</span>
            </div>
            <div class="card-badges">
              ${bestsellerBadge}
              ${customBadge}
              ${stockBadge}
            </div>
            <img
              src="${imgSrc}"
              data-fallback-src="${fallbackSvg}"
              class="${hasCustomPhoto ? "is-custom-photo" : ""}"
              alt="${escapeHtml(product.name)} — ${escapeHtml(product.category)}"
              loading="lazy"
              decoding="async"
            >
          </a>
        </div>

        <div class="card-body">
          <span class="card-cat">${escapeHtml(product.category)}</span>
          <h3 class="card-title">
            <a href="product-detail.html?id=${product.id}">${escapeHtml(product.name)}</a>
          </h3>
          ${renderStarRatingHtml(product.rating, product.review_count)}
          <p class="card-desc">${escapeHtml(product.description)}</p>
          <div class="card-footer">
            <div class="price-stack">
              <span class="card-price">${formatRM(product.price)}</span>
              <span class="card-stock">${inStock ? `${product.stock} in stock` : "Restocking soon"}</span>
            </div>
            <div class="card-actions">
              <a href="product-detail.html?id=${product.id}" class="btn btn-outline btn-sm">Details</a>
              <button
                type="button"
                class="btn btn-primary btn-sm quick-add-btn"
                data-product-id="${product.id}"
                ${!inStock ? "disabled" : ""}
                aria-label="Add ${escapeHtml(product.name)} to bag"
              >+ Bag</button>
            </div>
          </div>
        </div>
      </article>
    `;
  }

  /* ========================================================================
     8. Homepage Controller — Featured Depth Carousel & Skeleton Handoff
     ======================================================================== */
  async function initHomePage() {
    const track = document.getElementById("featuredProductsGrid");
    const viewport = document.getElementById("featuredCarouselViewport");
    const dotsWrap = document.getElementById("carouselDots");
    const prevBtn = document.getElementById("carouselPrevBtn");
    const nextBtn = document.getElementById("carouselNextBtn");
    if (!track || !viewport) return;

    track.innerHTML = renderSkeletonCards(4, true);

    let products = FALLBACK_PRODUCTS;
    try {
      const [fetched] = await Promise.all([
        fetchCatalogFromEndpoint(),
        new Promise((r) => setTimeout(r, 180))
      ]);
      products = fetched;
    } catch (_) {
      products = FALLBACK_PRODUCTS;
    }
    state.allProducts = products;
    renderLikesDrawer();

    const featuredIds = [1, 2, 6, 16, 11, 7];
    const featured = featuredIds
      .map((id) => products.find((p) => p.id === id))
      .filter(Boolean);

    track.innerHTML = featured
      .map((p, idx) => `<div class="depth-slide" data-slide-index="${idx}">${createProductCardHtml(p, idx)}</div>`)
      .join("");
    hydrateSmartImages(track);

    const slides = Array.from(track.querySelectorAll(".depth-slide"));
    let activeIdx = 0;

    if (dotsWrap) {
      dotsWrap.innerHTML = slides
        .map((_, i) => `<button type="button" class="carousel-dot${i === 0 ? " active" : ""}" data-dot-index="${i}" aria-label="Show featured craft ${i + 1}"></button>`)
        .join("");
    }

    function updateCarousel(index, extraOffsetPx = 0) {
      activeIdx = Math.max(0, Math.min(slides.length - 1, index));
      slides.forEach((slide, i) => {
        slide.classList.toggle("is-active", i === activeIdx);
        slide.classList.toggle("is-prev", i === activeIdx - 1);
        slide.classList.toggle("is-next", i === activeIdx + 1);
      });

      const activeSlide = slides[activeIdx];
      if (activeSlide) {
        const viewportWidth = viewport.clientWidth;
        const slideCenter = activeSlide.offsetLeft + activeSlide.offsetWidth / 2;
        const targetX = Math.round(viewportWidth / 2 - slideCenter + extraOffsetPx);
        track.style.transform = `translate3d(${targetX}px, 0, 0)`;
      }

      if (dotsWrap) {
        dotsWrap.querySelectorAll(".carousel-dot").forEach((dot, i) => {
          dot.classList.toggle("active", i === activeIdx);
        });
      }
    }

    if (prevBtn) prevBtn.addEventListener("click", () => updateCarousel(activeIdx > 0 ? activeIdx - 1 : slides.length - 1));
    if (nextBtn) nextBtn.addEventListener("click", () => updateCarousel(activeIdx < slides.length - 1 ? activeIdx + 1 : 0));

    if (dotsWrap) {
      dotsWrap.addEventListener("click", (e) => {
        const dot = e.target.closest(".carousel-dot");
        if (dot) updateCarousel(Number(dot.dataset.dotIndex));
      });
    }

    slides.forEach((slide, idx) => {
      slide.addEventListener("click", (e) => {
        if (idx !== activeIdx && !e.target.closest("a, button")) {
          e.preventDefault();
          updateCarousel(idx);
        }
      });
    });

    let dragStartX = 0;
    let dragDeltaX = 0;
    let isDragging = false;

    viewport.addEventListener("pointerdown", (e) => {
      if (e.target.closest("a, button")) return;
      isDragging = true;
      dragStartX = e.clientX;
      dragDeltaX = 0;
      track.classList.add("is-dragging");
    });

    window.addEventListener("pointermove", (e) => {
      if (!isDragging) return;
      const rawDelta = e.clientX - dragStartX;
      const atStartEdge = activeIdx === 0 && rawDelta > 0;
      const atEndEdge = activeIdx === slides.length - 1 && rawDelta < 0;
      dragDeltaX = (atStartEdge || atEndEdge) ? rawDelta * 0.28 : rawDelta;
      updateCarousel(activeIdx, dragDeltaX);
    });

    const finishDrag = () => {
      if (!isDragging) return;
      isDragging = false;
      track.classList.remove("is-dragging");
      if (dragDeltaX < -55 && activeIdx < slides.length - 1) {
        updateCarousel(activeIdx + 1);
      } else if (dragDeltaX > 55 && activeIdx > 0) {
        updateCarousel(activeIdx - 1);
      } else {
        updateCarousel(activeIdx);
      }
    };

    window.addEventListener("pointerup", finishDrag);
    window.addEventListener("pointercancel", finishDrag);
    window.addEventListener("resize", () => updateCarousel(activeIdx));

    requestAnimationFrame(() => {
      updateCarousel(0);
      restoreScrollPositionIfSaved();
    });
  }

  /* ========================================================================
     9. Catalog Page Controller — Skeleton Handoff, Filter Reflow, Mobile UX
     ======================================================================== */
  async function initCatalogPage() {
    const productGrid = document.getElementById("productGrid");
    if (!productGrid) return;

    const searchInput = document.getElementById("searchInput");
    const categorySelect = document.getElementById("categorySelect");
    const minPriceInput = document.getElementById("minPriceInput");
    const maxPriceInput = document.getElementById("maxPriceInput");
    const inStockOnly = document.getElementById("inStockOnly");
    const customisableOnly = document.getElementById("customisableOnly");
    const bestsellersOnly = document.getElementById("bestsellersOnly");
    const likedOnly = document.getElementById("likedOnly");
    const sortSelect = document.getElementById("sortSelect");
    const filterForm = document.getElementById("catalogFilterForm");
    const priceError = document.getElementById("priceFilterError");
    const pillButtons = document.querySelectorAll(".pill-btn");
    const filterPanel = document.getElementById("filterPanel");
    const mobileFilterToggle = document.getElementById("mobileFilterToggle");

    if (mobileFilterToggle && filterPanel) {
      mobileFilterToggle.addEventListener("click", () => {
        const open = filterPanel.classList.toggle("is-open");
        mobileFilterToggle.setAttribute("aria-expanded", String(open));
        mobileFilterToggle.textContent = open ? "Hide Filters" : "Filters";
      });
    }

    initFilterPillsScrollEnhancements();

    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has("category")) {
      state.category = urlParams.get("category");
      if (categorySelect) categorySelect.value = state.category;
      syncCategoryPills(state.category);
    }
    if (urlParams.has("q")) {
      state.query = urlParams.get("q");
      if (searchInput) searchInput.value = state.query;
    }
    if (urlParams.get("liked") === "1") {
      state.likedOnly = true;
      if (likedOnly) likedOnly.checked = true;
    }

    function syncCategoryPills(activeCat) {
      pillButtons.forEach((btn) => {
        btn.classList.toggle("active", btn.dataset.category === activeCat);
      });
    }

    function updateCatalogStickyString(totalCount) {
      const catLabel = state.likedOnly ? "My Likes" : (state.category === "all" ? "All Categories" : state.category);
      const sortOption = sortSelect ? sortSelect.options[sortSelect.selectedIndex].text : "Best Sellers";
      setStickyHeaderString(`Explore Crafts • ${catLabel} • ${sortOption} (${totalCount})`);
    }

    function validatePriceInputs() {
      priceError.textContent = "";
      const minVal = minPriceInput.value !== "" ? Number(minPriceInput.value) : null;
      const maxVal = maxPriceInput.value !== "" ? Number(maxPriceInput.value) : null;

      if ((minVal !== null && minVal < 0) || (maxVal !== null && maxVal < 0)) {
        priceError.textContent = "Prices cannot be negative.";
        return false;
      }
      if ((minVal !== null && minVal > 99999.99) || (maxVal !== null && maxVal > 99999.99)) {
        priceError.textContent = "Maximum price cannot exceed RM 99,999.99.";
        return false;
      }
      if (minVal !== null && maxVal !== null && minVal > maxVal) {
        priceError.textContent = "Minimum price cannot exceed maximum price.";
        return false;
      }

      state.minPrice = minVal;
      state.maxPrice = maxVal;
      return true;
    }

    function captureCardPositions() {
      const map = new Map();
      productGrid.querySelectorAll(".product-card[data-product-id]").forEach((card) => {
        map.set(card.dataset.productId, card.getBoundingClientRect());
      });
      return map;
    }

    function animateFilterReflow(prevRects) {
      if (!prevRects || prevRects.size === 0) return;
      productGrid.querySelectorAll(".product-card[data-product-id]").forEach((card) => {
        const oldRect = prevRects.get(card.dataset.productId);
        if (!oldRect) return;
        const newRect = card.getBoundingClientRect();
        const dx = oldRect.left - newRect.left;
        const dy = oldRect.top - newRect.top;
        if (Math.abs(dx) > 1 || Math.abs(dy) > 1) {
          card.classList.remove("card-reflow-enter");
          card.style.transition = "none";
          card.style.transform = `translate3d(${dx}px, ${dy}px, 0)`;
          requestAnimationFrame(() => {
            card.style.transition = "transform 360ms cubic-bezier(0.22, 1, 0.36, 1)";
            card.style.transform = "translate3d(0, 0, 0)";
            card.addEventListener("transitionend", () => {
              card.style.transition = "";
              card.style.transform = "";
            }, { once: true });
          });
        }
      });
    }

    let isInitialLoad = true;

    async function refreshCatalog(resetPage = true) {
      if (resetPage) state.page = 1;
      if (!validatePriceInputs()) return;

      const errorBanner = document.getElementById("catalogErrorBanner");
      const errorText = document.getElementById("catalogErrorText");
      const emptyState = document.getElementById("emptyCatalogState");
      const resultsSummary = document.getElementById("resultsSummary");
      const paginationEl = document.getElementById("paginationControls");

      errorBanner.hidden = true;
      const prevRects = isInitialLoad ? null : captureCardPositions();

      if (isInitialLoad) {
        productGrid.innerHTML = renderSkeletonCards(8, false);
      }

      try {
        const tasks = [
          fetchCatalogFromEndpoint({
            q: state.query,
            category: state.category,
            min_price: state.minPrice,
            max_price: state.maxPrice,
            in_stock: state.inStockOnly,
            sort: state.sort,
            page: state.page
          })
        ];
        if (isInitialLoad) tasks.push(new Promise((r) => setTimeout(r, 200)));

        const [products] = await Promise.all(tasks);
        state.allProducts = products;
        renderLikesDrawer();

        const matched = applyClientFilterAndSort(products);
        const totalItems = matched.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / ITEMS_PER_PAGE));
        if (state.page > totalPages) state.page = totalPages;

        const startIdx = (state.page - 1) * ITEMS_PER_PAGE;
        const pageSlice = matched.slice(startIdx, startIdx + ITEMS_PER_PAGE);

        updateCatalogStickyString(totalItems);

        if (totalItems === 0) {
          productGrid.innerHTML = "";
          emptyState.hidden = false;
          paginationEl.innerHTML = "";
          resultsSummary.textContent = "0 Sarawak crafts found";
        } else {
          emptyState.hidden = true;
          productGrid.innerHTML = pageSlice.map((p, idx) => createProductCardHtml(p, idx)).join("");
          hydrateSmartImages(productGrid);
          animateFilterReflow(prevRects);
          resultsSummary.textContent = `Showing ${startIdx + 1}–${Math.min(startIdx + ITEMS_PER_PAGE, totalItems)} of ${totalItems} Sarawak crafts`;
          renderPagination(paginationEl, totalPages);
        }

        if (isInitialLoad) {
          isInitialLoad = false;
          restoreScrollPositionIfSaved();
        }
      } catch (err) {
        errorText.textContent = err.message || "Unable to connect to product catalog endpoint.";
        errorBanner.hidden = false;
        if (!state.allProducts.length) {
          state.allProducts = FALLBACK_PRODUCTS;
        }
      }
    }

    function renderPagination(container, totalPages) {
      if (totalPages <= 1) {
        container.innerHTML = "";
        return;
      }
      let html = `<button type="button" class="page-btn" data-page="${state.page - 1}" ${state.page === 1 ? "disabled" : ""}>&laquo; Prev</button>`;
      for (let p = 1; p <= totalPages; p++) {
        html += `<button type="button" class="page-btn${p === state.page ? " active" : ""}" data-page="${p}">${p}</button>`;
      }
      html += `<button type="button" class="page-btn" data-page="${state.page + 1}" ${state.page === totalPages ? "disabled" : ""}>Next &raquo;</button>`;
      container.innerHTML = html;
    }

    let searchTimer = null;
    searchInput.addEventListener("input", () => {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => {
        state.query = searchInput.value;
        refreshCatalog(true);
      }, 200);
    });

    categorySelect.addEventListener("change", () => {
      state.category = categorySelect.value;
      syncCategoryPills(state.category);
      refreshCatalog(true);
    });

    pillButtons.forEach((btn) => {
      btn.addEventListener("click", () => {
        state.category = btn.dataset.category;
        categorySelect.value = state.category;
        syncCategoryPills(state.category);
        refreshCatalog(true);
      });
    });

    inStockOnly.addEventListener("change", () => {
      state.inStockOnly = inStockOnly.checked;
      refreshCatalog(true);
    });

    customisableOnly.addEventListener("change", () => {
      state.customisableOnly = customisableOnly.checked;
      refreshCatalog(true);
    });

    if (bestsellersOnly) {
      bestsellersOnly.addEventListener("change", () => {
        state.bestsellersOnly = bestsellersOnly.checked;
        refreshCatalog(true);
      });
    }

    if (likedOnly) {
      likedOnly.addEventListener("change", () => {
        state.likedOnly = likedOnly.checked;
        refreshCatalog(true);
      });
    }

    document.addEventListener("tutu:likes-changed", () => refreshCatalog(false));

    sortSelect.addEventListener("change", () => {
      state.sort = sortSelect.value;
      refreshCatalog(true);
    });

    filterForm.addEventListener("submit", (e) => {
      e.preventDefault();
      state.query = searchInput.value;
      refreshCatalog(true);
    });

    document.getElementById("paginationControls").addEventListener("click", (e) => {
      const btn = e.target.closest(".page-btn");
      if (!btn || btn.disabled) return;
      state.page = Number(btn.dataset.page);
      refreshCatalog(false);
      document.querySelector(".catalog-section").scrollIntoView({ behavior: "smooth" });
    });

    function resetAllFilters() {
      state.query = "";
      state.category = "all";
      state.minPrice = null;
      state.maxPrice = null;
      state.inStockOnly = false;
      state.customisableOnly = false;
      state.bestsellersOnly = false;
      state.likedOnly = false;
      state.sort = "bestsellers";
      state.page = 1;

      searchInput.value = "";
      categorySelect.value = "all";
      minPriceInput.value = "";
      maxPriceInput.value = "";
      inStockOnly.checked = false;
      customisableOnly.checked = false;
      if (bestsellersOnly) bestsellersOnly.checked = false;
      if (likedOnly) likedOnly.checked = false;
      sortSelect.value = "bestsellers";
      priceError.textContent = "";
      syncCategoryPills("all");
      refreshCatalog(true);
    }

    document.getElementById("resetFiltersBtn").addEventListener("click", resetAllFilters);
    document.getElementById("emptyResetBtn").addEventListener("click", resetAllFilters);
    document.getElementById("retryFetchBtn").addEventListener("click", () => refreshCatalog(false));

    await refreshCatalog(true);
  }

  function initFilterPillsScrollEnhancements() {
    const maskWrap = document.getElementById("categoryPillsMask");
    const track = document.getElementById("categoryPillsTrack");
    if (!maskWrap || !track) return;

    function updateScrollMasks() {
      const maxScroll = track.scrollWidth - track.clientWidth;
      if (maxScroll <= 2) {
        maskWrap.classList.remove("mask-left", "mask-right", "mask-both");
        return;
      }
      const leftHidden = track.scrollLeft > 4;
      const rightHidden = track.scrollLeft < maxScroll - 4;
      maskWrap.classList.toggle("mask-both", leftHidden && rightHidden);
      maskWrap.classList.toggle("mask-left", leftHidden && !rightHidden);
      maskWrap.classList.toggle("mask-right", !leftHidden && rightHidden);
    }

    try {
      const savedLeft = Number(sessionStorage.getItem(FILTER_SCROLL_KEY));
      if (savedLeft > 0) track.scrollLeft = savedLeft;
    } catch (_) {}

    track.addEventListener("scroll", () => {
      updateScrollMasks();
      try {
        sessionStorage.setItem(FILTER_SCROLL_KEY, String(Math.round(track.scrollLeft)));
      } catch (_) {}
    }, { passive: true });

    let touchStartX = 0;
    let pullOffset = 0;
    track.addEventListener("touchstart", (e) => {
      touchStartX = e.touches[0].clientX;
      pullOffset = 0;
    }, { passive: true });

    track.addEventListener("touchmove", (e) => {
      const dx = e.touches[0].clientX - touchStartX;
      const maxScroll = track.scrollWidth - track.clientWidth;
      if ((track.scrollLeft <= 0 && dx > 0) || (track.scrollLeft >= maxScroll - 1 && dx < 0)) {
        pullOffset = Math.max(-28, Math.min(28, dx * 0.22));
        track.style.transition = "none";
        track.style.transform = `translate3d(${pullOffset}px, 0, 0)`;
      }
    }, { passive: true });

    const releasePull = () => {
      if (pullOffset !== 0) {
        pullOffset = 0;
        track.style.transition = "transform 300ms cubic-bezier(0.22, 1, 0.36, 1)";
        track.style.transform = "translate3d(0, 0, 0)";
      }
    };
    track.addEventListener("touchend", releasePull, { passive: true });
    track.addEventListener("touchcancel", releasePull, { passive: true });

    window.addEventListener("resize", updateScrollMasks);
    requestAnimationFrame(updateScrollMasks);
  }

  /* ========================================================================
     10. Product Detail & Interactive Tote Customiser (product-detail.html)
     ======================================================================== */
  async function initProductDetailPage() {
    const detailSection = document.getElementById("productDetailSection");
    const detailSkeleton = document.getElementById("detailSkeleton");
    if (!detailSection) return;

    let products = FALLBACK_PRODUCTS;
    try {
      const [fetched] = await Promise.all([
        fetchCatalogFromEndpoint(),
        new Promise((r) => setTimeout(r, 180))
      ]);
      products = fetched;
    } catch (_) {
      products = FALLBACK_PRODUCTS;
    }
    state.allProducts = products;
    renderLikesDrawer();

    const urlParams = new URLSearchParams(window.location.search);
    const requestedId = Number(urlParams.get("id")) || 1;
    const product = products.find((p) => p.id === requestedId) || products[0];

    document.title = `${product.name} | Tutu Marketplace`;
    document.getElementById("breadcrumbCurrent").textContent = product.name;
    document.getElementById("detailCategoryBadge").textContent = product.category;
    document.getElementById("detailTitle").textContent = product.name;
    document.getElementById("detailDescription").textContent = product.description;
    document.getElementById("detailArtisan").textContent = product.artisan || "ToteCharm Sarawak";
    document.getElementById("detailSku").textContent = product.sku;

    const detailLikeBtn = document.getElementById("detailLikeBtn");
    if (detailLikeBtn) {
      detailLikeBtn.dataset.likeId = String(product.id);
      detailLikeBtn.addEventListener("click", () => toggleProductLike(product.id));
    }
    syncLikeButtonsInDom();

    const ratingRow = document.getElementById("detailRatingRow");
    if (ratingRow) {
      ratingRow.innerHTML = renderStarRatingHtml(product.rating, product.review_count);
    }

    const bestsellerBadge = document.getElementById("detailBestsellerBadge");
    if (bestsellerBadge) {
      bestsellerBadge.hidden = !product.bestseller;
    }

    const inStock = Number(product.stock) > 0 && product.is_available;
    const stockBadge = document.getElementById("detailStockBadge");
    stockBadge.textContent = inStock ? `In Stock (${product.stock} available)` : "Out of Stock";
    stockBadge.classList.toggle("out", !inStock);

    setStickyHeaderString(`${product.name} • ${formatRM(product.price)} • ${inStock ? "In Stock" : "Out of Stock"}`);

    const customBadge = document.getElementById("detailCustomBadge");
    customBadge.hidden = !product.customisable;

    const customiserFieldset = document.getElementById("customiserFieldset");
    customiserFieldset.hidden = !product.customisable;

    const customState = {
      colorHex: "#FAF6F0",
      colorName: "Natural Ecru",
      motif: "none",
      customText: ""
    };

    const artworkMount = document.getElementById("detailArtworkMount");
    const previewStage = document.getElementById("productPreviewStage");
    const liveOverlay = document.getElementById("liveCustomOverlay");
    const overlayMotifLabel = document.getElementById("overlayMotifLabel");
    const overlayCustomText = document.getElementById("overlayCustomText");
    const detailPriceEl = document.getElementById("detailPrice");
    const addonNoteEl = document.getElementById("detailAddonNote");
    const motifSelect = document.getElementById("motifSelect");
    const customTextInput = document.getElementById("customTextInput");
    const customTextError = document.getElementById("customTextError");
    const charCountEl = document.getElementById("charCount");

    function hasCustomisation() {
      return product.customisable && (customState.motif !== "none" || customState.customText.trim() !== "");
    }

    function updatePreviewStage() {
      const unitPrice = Number(product.price) + (hasCustomisation() ? CUSTOM_ADDON_FEE : 0);
      detailPriceEl.textContent = formatRM(unitPrice);
      addonNoteEl.hidden = !hasCustomisation();

      if (product.customisable) {
        previewStage.style.backgroundColor = customState.colorHex === "#1E1E24" ? "#EFECE6" : "#FFFDF9";
      }

      const fallbackSvg = buildCraftArtworkDataUri(
        product,
        customState.colorHex,
        customState.customText.trim() || product.motif
      );
     const variantPhoto = product.color_images && product.color_images[customState.colorHex];
      const defaultPhoto = (customState.colorHex === "#FAF6F0")
        ? (product.image && product.image.trim())
        : "";
      const activePhoto = (variantPhoto || defaultPhoto || "").trim();
      const usePhoto = Boolean(activePhoto);
      const imgSrc = usePhoto ? activePhoto : fallbackSvg;

      artworkMount.innerHTML = `<img src="${imgSrc}" data-fallback-src="${fallbackSvg}" alt="${escapeHtml(product.name)} preview" class="${usePhoto ? "is-custom-photo" : ""}">`;
      hydrateSmartImages(artworkMount);

      if (hasCustomisation()) {
        liveOverlay.hidden = false;
        overlayMotifLabel.textContent = customState.motif !== "none" ? customState.motif : "Custom Text Print";
        overlayCustomText.textContent = customState.customText.trim() || customState.colorName;
      } else {
        liveOverlay.hidden = true;
        overlayMotifLabel.textContent = "";
        overlayCustomText.textContent = "";
      }
    }

    document.querySelectorAll(".swatch-btn").forEach((btn) => {
      btn.addEventListener("click", () => {
        document.querySelectorAll(".swatch-btn").forEach((b) => b.classList.remove("active"));
        btn.classList.add("active");
        customState.colorHex = btn.dataset.color;
        customState.colorName = btn.dataset.colorName;
        document.getElementById("selectedColorName").textContent = customState.colorName;
        updatePreviewStage();
      });
    });

    motifSelect.addEventListener("change", () => {
      customState.motif = motifSelect.value;
      updatePreviewStage();
    });

    customTextInput.addEventListener("input", () => {
      const raw = customTextInput.value;
      charCountEl.textContent = String(raw.length);
      customTextError.textContent = "";

      if (raw !== "" && !/^[a-zA-Z0-9\s\-'.•]+$/.test(raw)) {
        customTextError.textContent = "Only letters, numbers, spaces, hyphens, and apostrophes are allowed.";
        return;
      }
      customState.customText = raw;
      updatePreviewStage();
    });

    const qtyInput = document.getElementById("detailQtyInput");
    const qtyError = document.getElementById("detailQtyError");
    const addBtn = document.getElementById("detailAddBtn");

    qtyInput.max = inStock ? String(product.stock) : "1";
    if (!inStock) {
      qtyInput.disabled = true;
      addBtn.disabled = true;
      addBtn.textContent = "Out of Stock";
    }

    function validateDetailQty() {
      qtyError.textContent = "";
      if (!inStock) {
        qtyError.textContent = "This item is currently out of stock.";
        return null;
      }
      const val = Number(qtyInput.value);
      if (!Number.isInteger(val) || val < 1) {
        qtyError.textContent = "Please enter a whole quantity of at least 1.";
        return null;
      }
      if (val > Number(product.stock)) {
        qtyError.textContent = `Only ${product.stock} units are currently available in stock.`;
        return null;
      }
      return val;
    }

    document.getElementById("qtyMinusBtn").addEventListener("click", () => {
      const current = Number(qtyInput.value) || 1;
      if (current > 1) {
        qtyInput.value = String(current - 1);
        validateDetailQty();
      }
    });

    document.getElementById("qtyPlusBtn").addEventListener("click", () => {
      const current = Number(qtyInput.value) || 1;
      if (current < Number(product.stock)) {
        qtyInput.value = String(current + 1);
        validateDetailQty();
      } else {
        qtyError.textContent = `Maximum available stock is ${product.stock}.`;
      }
    });

    qtyInput.addEventListener("input", validateDetailQty);

    document.getElementById("addToCartDetailForm").addEventListener("submit", (e) => {
      e.preventDefault();
      if (customTextError.textContent !== "") return;
      const validQty = validateDetailQty();
      if (!validQty) return;

      const isCustom = hasCustomisation();
      const customSummary = isCustom
        ? `${customState.colorName} | ${customState.motif !== "none" ? customState.motif : "Standard"}${customState.customText.trim() ? ` | "${customState.customText.trim()}"` : ""}`
        : (product.customisable ? `${customState.colorName} (Standard)` : "Standard Edition");

      const selectedVariantPhoto = (product.color_images && product.color_images[customState.colorHex]) || "";
      const matchedVariant = Array.isArray(product.variants)
        ? product.variants.find((v) => String(v.colour || "").toLowerCase().includes(customState.colorName.split(" ")[0].toLowerCase()))
        : null;

      addItemToCart(product, validQty, {
        isCustom,
        unitPrice: Number(product.price) + (isCustom ? CUSTOM_ADDON_FEE : 0),
        customSummary,
        thumb: selectedVariantPhoto || undefined,
        variant_id: matchedVariant ? matchedVariant.variant_id : (product.default_variant_id || null),
        custom_text: customState.customText.trim(),
        motif: customState.motif,
        colour: customState.colorName
      });
    });

    updatePreviewStage();

    if (detailSkeleton) detailSkeleton.hidden = true;
    detailSection.hidden = false;
    detailSection.classList.add("card-reflow-enter");

    const relatedGrid = document.getElementById("relatedProductsGrid");
    if (relatedGrid) {
      const related = products
        .filter((p) => p.category === product.category && p.id !== product.id)
        .slice(0, 4);
      relatedGrid.innerHTML = related.map((p, idx) => createProductCardHtml(p, idx)).join("");
      hydrateSmartImages(relatedGrid);
    }

    restoreScrollPositionIfSaved();
  }

  /* ========================================================================
     11. Bag Drawer: Empty-State Locking, Cross-Variant Stock, Swipe & Undo
     ======================================================================== */
  function loadCart() {
    try {
      const raw = localStorage.getItem(CART_STORAGE_KEY);
      return raw ? JSON.parse(raw) : [];
    } catch (_) {
      return [];
    }
  }

  function saveCart() {
    localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(state.cart));
    renderCartDrawer();
  }

  function cloneCartSnapshot() {
    return JSON.parse(JSON.stringify(state.cart));
  }

  function getTotalInBagForProduct(productId) {
    return state.cart
      .filter((item) => Number(item.id) === Number(productId))
      .reduce((sum, item) => sum + item.quantity, 0);
  }

  function removeQuantityFromCart(key, removeCount) {
    const idx = state.cart.findIndex((i) => i.key === key);
    if (idx === -1) return;

    const item = state.cart[idx];
    const qtyToRemove = Math.min(item.quantity, Math.max(1, Number(removeCount) || item.quantity));
    state.undoSnapshot = cloneCartSnapshot();
    state.undoType = "cart";

    if (qtyToRemove >= item.quantity) {
      state.cart.splice(idx, 1);
      saveCart();
      showToast(`Removed "${item.name}" from bag`, "Undo");
    } else {
      item.quantity -= qtyToRemove;
      saveCart();
      showToast(`Removed ${qtyToRemove}× "${item.name}"`, "Undo");
    }
  }

  function addItemToCart(product, quantity = 1, options = {}) {
    if (!product || Number(product.stock) <= 0) {
      showToast("Sorry, this craft is out of stock.");
      return;
    }

    const customSummary = options.customSummary || "Standard Edition";
    const unitPrice = options.unitPrice || Number(product.price);
    const key = `${product.id}::${customSummary}`;

    // Combined stock check across ALL variants of the same product
    const combinedInBag = getTotalInBagForProduct(product.id);
    if (combinedInBag + quantity > Number(product.stock)) {
      showToast(`Stock limit reached (${product.stock} total available for this craft).`);
      return;
    }

    const existing = state.cart.find((item) => item.key === key);
    const thumb = options.thumb
      || ((product.image && product.image.trim() !== "")
        ? product.image.trim()
        : buildCraftArtworkDataUri(product));

    if (existing) {
      existing.quantity += quantity;
    } else {
      state.cart.push({
        key,
        id: product.id,
        variant_id: options.variant_id || product.default_variant_id || null,
        name: product.name,
        category: product.category,
        unitPrice,
        quantity,
        stock: Number(product.stock),
        customSummary,
        custom_text: options.custom_text || "",
        motif: options.motif || "none",
        colour: options.colour || "Standard",
        thumb
      });
    }

    saveCart();
    showToast(`Added "${product.name}" to your bag.`);
    openDrawer("cart");
  }

  function renderCartDrawer() {
    const badge = document.getElementById("cartBadge");
    const container = document.getElementById("cartItemsContainer");
    const subtotalEl = document.getElementById("cartSubtotal");
    const discountRow = document.getElementById("discountRow");
    const discountEl = document.getElementById("cartDiscount");
    const totalEl = document.getElementById("cartTotal");
    const promoInput = document.getElementById("promoInput");
    const applyPromoBtn = document.getElementById("applyPromoBtn");
    const promoFeedback = document.getElementById("promoFeedback");
    const checkoutBtn = document.getElementById("proceedCheckoutBtn");
    const clearCartBtn = document.getElementById("clearCartBtn");
    const bundleMeter = document.getElementById("bundleMeter");
    const bundleMeterText = document.getElementById("bundleMeterText");
    const bundleMeterFill = document.getElementById("bundleMeterFill");
    const bundleQuickApplyBtn = document.getElementById("bundleQuickApplyBtn");

    const totalCount = state.cart.reduce((sum, item) => sum + item.quantity, 0);
    if (badge) badge.textContent = String(totalCount);

    const isEmpty = state.cart.length === 0;

    // Lock / Unlock Proceed to Checkout, Promo Code & Clear Bag strictly on empty state
    if (checkoutBtn) {
      checkoutBtn.classList.toggle("is-disabled", isEmpty);
      checkoutBtn.setAttribute("aria-disabled", String(isEmpty));
      checkoutBtn.tabIndex = isEmpty ? -1 : 0;
    }
    if (promoInput) {
      promoInput.disabled = isEmpty;
      promoInput.placeholder = isEmpty ? "Add items to use promo code" : "Promo code (try TUTU20)";
      if (isEmpty) promoInput.value = "";
    }
    if (applyPromoBtn) {
      applyPromoBtn.disabled = isEmpty;
    }
    if (clearCartBtn) {
      clearCartBtn.disabled = isEmpty;
    }

    if (!container) return;

    if (isEmpty) {
      container.innerHTML = `
        <div class="empty-state">
          <h3>Your craft bag is empty</h3>
          <p>Explore customisable canvas totes and Sarawak handicrafts to begin.</p>
          <a href="products.html" class="btn btn-primary btn-sm">Browse Crafts</a>
        </div>
      `;
      if (bundleMeter) bundleMeter.hidden = true;
      if (promoFeedback) promoFeedback.textContent = "";
      subtotalEl.textContent = "RM 0.00";
      discountRow.hidden = true;
      totalEl.textContent = "RM 0.00";
      return;
    }

    container.innerHTML = state.cart
      .map((item) => {
        let removeControl = "";
        if (item.quantity > 1) {
          let opts = "";
          for (let n = 1; n < item.quantity; n++) {
            opts += `<option value="${n}">-${n}</option>`;
          }
          opts += `<option value="${item.quantity}">All (${item.quantity})</option>`;
          removeControl = `
            <div class="cart-remove-group">
              <label class="sr-only">Quantity to remove</label>
              <select class="remove-qty-select" data-remove-select="${escapeHtml(item.key)}" aria-label="Choose quantity to remove for ${escapeHtml(item.name)}">
                ${opts}
              </select>
              <button type="button" class="remove-action-btn" data-cart-action="remove-qty" data-key="${escapeHtml(item.key)}">Remove</button>
            </div>
          `;
        } else {
          removeControl = `
            <button type="button" class="remove-action-btn" data-cart-action="remove-all" data-key="${escapeHtml(item.key)}">Remove</button>
          `;
        }

        return `
        <div class="cart-swipe-row" data-swipe-key="${escapeHtml(item.key)}">
          <div class="cart-swipe-bg" aria-hidden="true">Release to Remove</div>
          <div class="cart-item" data-swipe-card>
            <img src="${item.thumb}" alt="${escapeHtml(item.name)}" class="cart-item-thumb">
            <div class="cart-item-main">
              <div class="cart-item-info">
                <strong>${escapeHtml(item.name)}</strong>
                <span class="cart-item-meta">${escapeHtml(item.customSummary)}</span>
                <span class="cart-item-price">${formatRM(item.unitPrice)} &times; ${item.quantity}</span>
              </div>
              <div class="cart-item-bar">
                <div class="cart-item-controls">
                  <button type="button" class="mini-qty-btn" data-cart-action="dec" data-key="${escapeHtml(item.key)}" aria-label="Decrease quantity">&minus;</button>
                  <span class="mono">${item.quantity}</span>
                  <button type="button" class="mini-qty-btn" data-cart-action="inc" data-key="${escapeHtml(item.key)}" aria-label="Increase quantity">+</button>
                </div>
                ${removeControl}
              </div>
            </div>
          </div>
        </div>
      `;
      })
      .join("");

    attachCartSwipeGestures(container);

    const subtotal = state.cart.reduce((sum, item) => sum + item.unitPrice * item.quantity, 0);
    const toteCount = state.cart
      .filter((item) => item.category.toLowerCase().includes("tote"))
      .reduce((sum, item) => sum + item.quantity, 0);

    // Update TUTU20 Bundle Progress Meter
    if (bundleMeter && bundleMeterText && bundleMeterFill && bundleQuickApplyBtn) {
      bundleMeter.hidden = false;
      const pct = Math.min(100, Math.round((toteCount / 2) * 100));
      bundleMeterFill.style.width = `${pct}%`;
      if (toteCount >= 2) {
        const alreadyApplied = state.promoCode.toUpperCase() === "TUTU20";
        bundleMeterText.textContent = alreadyApplied
          ? "20% Take-2 Tote Bundle unlocked & active!"
          : "You unlocked 20% off with code TUTU20!";
        bundleQuickApplyBtn.hidden = alreadyApplied;
      } else {
        const remaining = 2 - toteCount;
        bundleMeterText.textContent = `Add ${remaining} more tote bag${remaining > 1 ? "s" : ""} to unlock 20% off (TUTU20)`;
        bundleQuickApplyBtn.hidden = true;
      }
    }

    let discount = 0;
    if (promoInput) promoInput.value = state.promoCode;

    if (!state.promoCode) {
      if (promoFeedback) promoFeedback.textContent = "";
    } else if (state.promoCode.toUpperCase() === "TUTU20") {
      if (toteCount >= 2) {
        discount = subtotal * 0.20;
        if (promoFeedback) promoFeedback.textContent = "TUTU20 applied: 20% off Take-2 tote bundle!";
      } else {
        if (promoFeedback) promoFeedback.textContent = "Add at least 2 tote bags to activate TUTU20.";
      }
    } else {
      if (promoFeedback) promoFeedback.textContent = "Invalid promo code. Try TUTU20 for 2+ totes.";
    }

    if (discount > 0) {
      discountRow.hidden = false;
      discountEl.textContent = "-" + formatRM(discount);
    } else {
      discountRow.hidden = true;
    }

    subtotalEl.textContent = formatRM(subtotal);
    totalEl.textContent = formatRM(Math.max(0, subtotal - discount));
  }

  function attachCartSwipeGestures(container) {
    container.querySelectorAll(".cart-swipe-row").forEach((row) => {
      const card = row.querySelector("[data-swipe-card]");
      const key = row.dataset.swipeKey;
      if (!card || !key) return;

      let startX = 0;
      let deltaX = 0;
      let swiping = false;

      card.addEventListener("pointerdown", (e) => {
        if (e.target.closest("button, select, input, a")) return;
        swiping = true;
        startX = e.clientX;
        deltaX = 0;
        card.classList.add("is-swiping");
        card.setPointerCapture(e.pointerId);
      });

      card.addEventListener("pointermove", (e) => {
        if (!swiping) return;
        const raw = e.clientX - startX;
        deltaX = raw < 0 ? Math.max(-145, raw) : Math.min(18, raw * 0.2);
        card.style.transform = `translate3d(${deltaX}px, 0, 0)`;
      });

      const endSwipe = () => {
        if (!swiping) return;
        swiping = false;
        card.classList.remove("is-swiping");
        if (deltaX <= -85) {
          card.style.transform = "translate3d(-110%, 0, 0)";
          setTimeout(() => removeQuantityFromCart(key, 9999), 150);
        } else {
          card.style.transform = "translate3d(0, 0, 0)";
        }
      };

      card.addEventListener("pointerup", endSwipe);
      card.addEventListener("pointercancel", endSwipe);
    });
  }

  /* ========================================================================
     12. Unified Drawer Controller (Bag & Likes) + Toast
     ======================================================================== */
  function openDrawer(which) {
    const cartDrawer = document.getElementById("cartDrawer");
    const likesDrawer = document.getElementById("likesDrawer");
    const backdrop = document.getElementById("drawerBackdrop");
    if (!backdrop) return;

    if (cartDrawer) {
      const openCart = which === "cart";
      cartDrawer.classList.toggle("open", openCart);
      cartDrawer.setAttribute("aria-hidden", String(!openCart));
    }
    if (likesDrawer) {
      const openLikes = which === "likes";
      likesDrawer.classList.toggle("open", openLikes);
      likesDrawer.setAttribute("aria-hidden", String(!openLikes));
    }
    backdrop.hidden = false;
  }

  function closeAllDrawers() {
    const cartDrawer = document.getElementById("cartDrawer");
    const likesDrawer = document.getElementById("likesDrawer");
    const backdrop = document.getElementById("drawerBackdrop");

    if (cartDrawer) {
      cartDrawer.classList.remove("open");
      cartDrawer.setAttribute("aria-hidden", "true");
    }
    if (likesDrawer) {
      likesDrawer.classList.remove("open");
      likesDrawer.setAttribute("aria-hidden", "true");
    }
    if (backdrop) backdrop.hidden = true;
  }

  let toastTimer = null;
  function showToast(message, actionLabel = "") {
    const toast = document.getElementById("toastNotice");
    const msgEl = document.getElementById("toastMsg");
    const undoBtn = document.getElementById("toastUndoBtn");
    if (!toast || !msgEl) return;

    msgEl.textContent = message;
    if (undoBtn) {
      undoBtn.hidden = !actionLabel;
      undoBtn.textContent = actionLabel || "Undo";
    }

    toast.classList.add("show");
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
      toast.classList.remove("show");
      if (actionLabel) {
        state.undoSnapshot = null;
        state.undoType = null;
      }
    }, actionLabel ? 5200 : 2600);
  }

  /* ========================================================================
     13. Global Events & App Bootstrap
     ======================================================================== */
  function bindGlobalEvents() {
    const navToggle = document.getElementById("navToggle");
    const primaryNav = document.getElementById("primaryNav");
    if (navToggle && primaryNav) {
      navToggle.addEventListener("click", () => {
        const expanded = navToggle.getAttribute("aria-expanded") === "true";
        navToggle.setAttribute("aria-expanded", String(!expanded));
        primaryNav.classList.toggle("open");
      });
    }

    const cartOpenBtn = document.getElementById("cartOpenBtn");
    const cartCloseBtn = document.getElementById("cartCloseBtn");
    const likesOpenBtn = document.getElementById("likesOpenBtn");
    const likesCloseBtn = document.getElementById("likesCloseBtn");
    const backdrop = document.getElementById("drawerBackdrop");

    if (cartOpenBtn) cartOpenBtn.addEventListener("click", () => openDrawer("cart"));
    if (cartCloseBtn) cartCloseBtn.addEventListener("click", closeAllDrawers);
    if (likesOpenBtn) likesOpenBtn.addEventListener("click", () => {
      renderLikesDrawer();
      openDrawer("likes");
    });
    if (likesCloseBtn) likesCloseBtn.addEventListener("click", closeAllDrawers);
    if (backdrop) backdrop.addEventListener("click", closeAllDrawers);

    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape") closeAllDrawers();
    });

    // Block disabled links (empty Proceed to Checkout / empty Likes filter)
    document.addEventListener("click", (e) => {
      const disabledLink = e.target.closest("a.is-disabled");
      if (disabledLink) {
        e.preventDefault();
        return;
      }

      const likeBtn = e.target.closest(".card-like-btn[data-like-id]");
      if (likeBtn) {
        e.preventDefault();
        e.stopPropagation();
        toggleProductLike(likeBtn.dataset.likeId);
        return;
      }

      const unlikeBtn = e.target.closest("[data-unlike-id]");
      if (unlikeBtn) {
        toggleProductLike(unlikeBtn.dataset.unlikeId);
        return;
      }

      const quickBtn = e.target.closest(".quick-add-btn");
      if (quickBtn) {
        const id = Number(quickBtn.dataset.productId);
        const product = (state.allProducts.length ? state.allProducts : FALLBACK_PRODUCTS).find((p) => p.id === id);
        if (product) addItemToCart(product, 1);
        return;
      }

      const cartCtrl = e.target.closest("[data-cart-action]");
      if (cartCtrl) {
        const key = cartCtrl.dataset.key;
        const action = cartCtrl.dataset.cartAction;
        const idx = state.cart.findIndex((i) => i.key === key);
        if (idx !== -1) {
          if (action === "inc") {
            const combined = getTotalInBagForProduct(state.cart[idx].id);
            if (combined < state.cart[idx].stock) {
              state.cart[idx].quantity += 1;
              saveCart();
            } else {
              showToast(`Maximum stock (${state.cart[idx].stock}) reached.`);
            }
          } else if (action === "dec") {
            removeQuantityFromCart(key, 1);
          } else if (action === "remove-all") {
            removeQuantityFromCart(key, state.cart[idx].quantity);
          } else if (action === "remove-qty") {
            const row = cartCtrl.closest(".cart-swipe-row");
            const sel = row ? row.querySelector(".remove-qty-select") : null;
            const qty = sel ? Number(sel.value) : 1;
            removeQuantityFromCart(key, qty);
          }
        }
      }
    });

    // Likes Opt-In LocalStorage Toggle & Clear Likes
    const likesPersistToggle = document.getElementById("likesPersistToggle");
    if (likesPersistToggle) {
      likesPersistToggle.addEventListener("change", () => {
        setLikesPersistOptIn(likesPersistToggle.checked);
      });
    }

    const clearLikesBtn = document.getElementById("clearLikesBtn");
    if (clearLikesBtn) {
      clearLikesBtn.addEventListener("click", () => {
        if (!state.likes.length) return;
        state.undoSnapshot = [...state.likes];
        state.undoType = "likes";
        state.likes = [];
        saveLikes();
        showToast("Likes cleared.", "Undo");
      });
    }

    // Toast Undo / One-Tap Opt-In Action
    const toastUndoBtn = document.getElementById("toastUndoBtn");
    if (toastUndoBtn) {
      toastUndoBtn.addEventListener("click", () => {
        if (state.undoType === "cart" && state.undoSnapshot) {
          state.cart = state.undoSnapshot;
          state.undoSnapshot = null;
          state.undoType = null;
          saveCart();
          showToast("Bag restored.");
        } else if (state.undoType === "likes" && state.undoSnapshot) {
          state.likes = state.undoSnapshot;
          state.undoSnapshot = null;
          state.undoType = null;
          saveLikes();
          showToast("Likes restored.");
        } else if (state.undoType === "optin") {
          state.undoType = null;
          setLikesPersistOptIn(true);
        }
      });
    }

    // Promo Code Apply & Quick Bundle Apply
    const applyPromoBtn = document.getElementById("applyPromoBtn");
    const promoInput = document.getElementById("promoInput");
    if (applyPromoBtn && promoInput) {
      applyPromoBtn.addEventListener("click", () => {
        if (state.cart.length === 0) return;
        const code = promoInput.value.trim().toUpperCase();
        state.promoCode = code;
        localStorage.setItem(PROMO_STORAGE_KEY, code);
        renderCartDrawer();
      });
    }

    const bundleQuickApplyBtn = document.getElementById("bundleQuickApplyBtn");
    if (bundleQuickApplyBtn) {
      bundleQuickApplyBtn.addEventListener("click", () => {
        if (state.cart.length === 0) return;
        state.promoCode = "TUTU20";
        localStorage.setItem(PROMO_STORAGE_KEY, "TUTU20");
        renderCartDrawer();
        showToast("TUTU20 applied — 20% off unlocked!");
      });
    }

    const clearCartBtn = document.getElementById("clearCartBtn");
    if (clearCartBtn) {
      clearCartBtn.addEventListener("click", () => {
        if (!state.cart.length) return;
        state.undoSnapshot = cloneCartSnapshot();
        state.undoType = "cart";
        state.cart = [];
        saveCart();
        showToast("Shopping bag cleared.", "Undo");
      });
    }

    const yearEl = document.getElementById("currentYear");
    if (yearEl) yearEl.textContent = String(new Date().getFullYear());
  }

  document.addEventListener("DOMContentLoaded", () => {
    bindGlobalEvents();
    initNavPillGlide();
    initStickyHeaderBehavior();
    initFooterAccordions();
    syncLikeButtonsInDom();
    renderLikesDrawer();
    renderCartDrawer();

    const page = document.body.dataset.page;
    if (page === "home") initHomePage();
    if (page === "products") initCatalogPage();
    if (page === "detail") initProductDetailPage();
  });
})();
