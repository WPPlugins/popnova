/**
 * Popnova – English template library (names, descriptions and texts), loaded when the admin is in English.
 * Plain, hand-editable data (not minified, no build step): each entry is merged over the French template
 * of assets/js/templates.js, section by section.
 */
(function (root) {
    'use strict';
    var EN = {
        "categories": {
            "all": "All",
            "essentiel": "Essentials",
            "promo": "Sales",
            "newsletter": "Newsletter",
            "annonce": "Announcements",
            "evenement": "Events",
            "image": "Image only",
            "premium": "Elegant",
            "verification": "Verification"
        },
        "defaults": {
            "content": {
                "title": "Welcome to our site",
                "text": "Sign up and get <strong>10% off</strong> your first order."
            },
            "close": {
                "label": "Close"
            },
            "buttons": {
                "primary_text": "Claim my offer",
                "secondary_text": "No thanks"
            }
        },
        "templates": {
            "classic": {
                "name": "Classic",
                "description": "Centered white card, clean and effective."
            },
            "newsletter-split": {
                "name": "Newsletter Split",
                "description": "Image on the left, text and call to action on the right.",
                "design": {
                    "content": {
                        "badge": "Newsletter",
                        "title": "Stay in the loop",
                        "text": "Get our news, tips and exclusive offers straight to your inbox.",
                        "footnote": "No spam. Unsubscribe in one click."
                    },
                    "buttons": {
                        "primary_text": "Sign me up"
                    }
                }
            },
            "flash-promo": {
                "name": "Flash Sale",
                "description": "Vibrant gradient, bold headline and pulsing button.",
                "design": {
                    "content": {
                        "badge": "Limited offer",
                        "title": "30% off everything",
                        "text": "For 48 hours only. Use code <strong>FLASH30</strong> at checkout."
                    },
                    "buttons": {
                        "primary_text": "Grab the deal",
                        "secondary_text": "Later"
                    }
                }
            },
            "minimal": {
                "name": "Minimal",
                "description": "Black and white, square corners, serif typography.",
                "design": {
                    "content": {
                        "title": "A new collection",
                        "text": "Timeless pieces, made to last. Be the first to discover them."
                    },
                    "buttons": {
                        "primary_text": "Discover"
                    }
                }
            },
            "dark-elegant": {
                "name": "Dark Elegant",
                "description": "Night background, gold accents and refined typography.",
                "design": {
                    "content": {
                        "badge": "Members only",
                        "title": "An exceptional experience",
                        "text": "Join our private circle and get access to exclusive sales."
                    },
                    "buttons": {
                        "primary_text": "Join the circle"
                    }
                }
            },
            "image-card": {
                "name": "Illustrated Card",
                "description": "Large image on top, centered content below.",
                "design": {
                    "content": {
                        "title": "Welcome 👋",
                        "text": "Discover everything we have prepared for you this season."
                    },
                    "buttons": {
                        "primary_text": "Let’s go"
                    }
                }
            },
            "fullscreen-hero": {
                "name": "Full Screen",
                "description": "Immersive full-screen popup with a background image.",
                "design": {
                    "content": {
                        "badge": "Launch",
                        "title": "The future starts now",
                        "text": "Discover our new platform, designed to save you time every day."
                    },
                    "buttons": {
                        "primary_text": "Discover",
                        "secondary_text": "Continue to the site"
                    }
                }
            },
            "announcement-bar": {
                "name": "Announcement Bar",
                "description": "Slim banner at the bottom of the page, without darkening the site.",
                "design": {
                    "content": {
                        "title": "🚚 Free shipping",
                        "text": "on orders over €50, until Sunday."
                    },
                    "buttons": {
                        "primary_text": "Shop now"
                    }
                }
            },
            "slide-in": {
                "name": "Subtle Slide-in",
                "description": "Small card at the bottom right that does not block browsing.",
                "design": {
                    "content": {
                        "title": "Need help?",
                        "text": "Our team replies in under 5 minutes."
                    },
                    "buttons": {
                        "primary_text": "Chat"
                    }
                }
            },
            "age-gate": {
                "name": "Age Verification",
                "description": "Two clear choices, blurred background, no close button.",
                "design": {
                    "content": {
                        "title": "Are you over 18?",
                        "text": "This site is for adults only. Please confirm your age to continue.",
                        "footnote": "Please drink responsibly."
                    },
                    "buttons": {
                        "primary_text": "Yes, I am over 18",
                        "secondary_text": "No, leave"
                    }
                }
            },
            "glass": {
                "name": "Glassmorphism",
                "description": "Translucent frame on a blurred background, very modern.",
                "design": {
                    "content": {
                        "badge": "New",
                        "title": "Version 3.0 is here",
                        "text": "Faster, simpler, more beautiful. Discover everything that’s new."
                    },
                    "buttons": {
                        "primary_text": "See what’s new"
                    }
                }
            },
            "gift": {
                "name": "Welcome Gift",
                "description": "Image on the right, warm tone and a promo code.",
                "design": {
                    "content": {
                        "badge": "Gift",
                        "title": "A gift is waiting for you 🎁",
                        "text": "On your first visit, enjoy <strong>15% off</strong> with code <strong>WELCOME</strong>."
                    },
                    "buttons": {
                        "primary_text": "Use my code",
                        "secondary_text": "No thanks"
                    }
                }
            },
            "cookie-notice": {
                "name": "Info Notice",
                "description": "Small information box at the bottom left.",
                "design": {
                    "content": {
                        "title": "🍪 A quick note",
                        "text": "We use cookies to improve your experience on our site."
                    },
                    "buttons": {
                        "primary_text": "Got it",
                        "secondary_text": "Learn more"
                    }
                }
            },
            "neon": {
                "name": "Neon",
                "description": "Dark background, electric colors and a glowing halo.",
                "design": {
                    "content": {
                        "badge": "Black Friday",
                        "title": "Up to 50% off",
                        "text": "The best deals of the year, for 3 days only."
                    },
                    "buttons": {
                        "primary_text": "See the deals"
                    }
                }
            },
            "exit-intent": {
                "name": "Wait!",
                "description": "Keeps visitors who are about to leave with an offer.",
                "design": {
                    "content": {
                        "badge": "Before you go…",
                        "title": "Wait! ✋",
                        "text": "Here is <strong>€10 off</strong> your first order. It would be a shame to miss it.",
                        "footnote": "Valid for 24 h, on orders over €40."
                    },
                    "buttons": {
                        "primary_text": "Claim my €10",
                        "secondary_text": "No, I’d rather pay full price"
                    }
                }
            },
            "pastel-nature": {
                "name": "Pastel Nature",
                "description": "Soothing green tones, plant image on the left.",
                "design": {
                    "content": {
                        "badge": "The green letter",
                        "title": "A little calm in your inbox",
                        "text": "One letter a month: our inspirations, tips for a gentler everyday life and early access to what’s new.",
                        "footnote": "One letter a month, never more."
                    },
                    "buttons": {
                        "primary_text": "Get the letter"
                    }
                }
            },
            "webinar": {
                "name": "Webinar",
                "description": "Banner on top, highlighted date and registration.",
                "design": {
                    "content": {
                        "badge": "Thursday · 6:00 pm · Online",
                        "title": "Free webinar: double your sales in 30 days",
                        "text": "45 minutes of practical methods, followed by a live Q&A session.",
                        "footnote": "Limited seats · Replay sent to everyone registered."
                    },
                    "buttons": {
                        "primary_text": "Save my seat"
                    }
                }
            },
            "top-bar": {
                "name": "Top Banner",
                "description": "Colored bar at the top of the page for a short announcement.",
                "design": {
                    "content": {
                        "title": "✨ New",
                        "text": "Our mobile app is finally here."
                    },
                    "buttons": {
                        "primary_text": "Download"
                    }
                }
            },
            "brutalist": {
                "name": "Brutalist",
                "description": "Thick borders, square corners and bold colors.",
                "design": {
                    "content": {
                        "badge": "Drop #07",
                        "title": "LIMITED RELEASE",
                        "text": "200 pieces. Not one more. Sign up for access 1 hour before everyone else."
                    },
                    "buttons": {
                        "primary_text": "Early access →"
                    }
                }
            },
            "feedback": {
                "name": "Your Feedback",
                "description": "Small card asking for feedback, without blocking.",
                "design": {
                    "content": {
                        "title": "Your opinion matters ⭐",
                        "text": "Two minutes to tell us what you think of your experience?"
                    },
                    "buttons": {
                        "primary_text": "Give feedback",
                        "secondary_text": "Later"
                    }
                }
            },
            "holidays": {
                "name": "Holiday Season",
                "description": "Deep red, gold and classic typography for the holidays.",
                "design": {
                    "content": {
                        "badge": "🎄 Limited edition",
                        "title": "Happy holidays!",
                        "text": "Guaranteed delivery before December 24 and free gift wrapping on every order.",
                        "footnote": "Order before December 20."
                    },
                    "buttons": {
                        "primary_text": "Find the perfect gift"
                    }
                }
            },
            "image-only": {
                "name": "Image Only",
                "description": "Upload an image (poster, promo visual…): it is shown on its own, with no text.",
                "design": {
                    "image": {
                        "alt": "Promotional visual"
                    }
                }
            },
            "image-wide": {
                "name": "Wide Image",
                "description": "A landscape image (banner), large and centered.",
                "design": {
                    "image": {
                        "alt": "Banner"
                    }
                }
            },
            "image-corner": {
                "name": "Corner Image",
                "description": "Small image at the bottom right, without darkening the site.",
                "design": {
                    "image": {
                        "alt": "Promotional visual"
                    }
                }
            }
        }
    };
    function merge(base, over) {
        var out = {};
        Object.keys(base || {}).forEach(function (s) { out[s] = Object.assign({}, base[s]); });
        Object.keys(over || {}).forEach(function (s) { out[s] = Object.assign({}, out[s] || {}, over[s]); });
        return out;
    }
    var original = root.BApopupTemplates;
    if (typeof original === 'function') {
        root.BApopupTemplates = function (img) {
            return original(img).map(function (t) {
                var tr = EN.templates[t.id];
                if (!tr) return t;
                return Object.assign({}, t, { name: tr.name, description: tr.description, design: merge(t.design, tr.design) });
            });
        };
    }
    root.BApopupTemplateCategories = Object.assign({}, root.BApopupTemplateCategories || {}, EN.categories);
    root.BApopupDefaultsEN = EN.defaults;
})(window);
