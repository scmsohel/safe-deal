# Design system

Direction: modern, minimal, professional, trustworthy. A long landing page that builds trust (like ShopnoLink and Saidify WiFi, which the owner shared as references). Green, navy and orange. The clickable prototypes in `design/prototypes/` are the visual reference, copy their look.

## Colours (define as CSS variables, both themes)

| Token | Light | Dark |
|---|---|---|
| Primary green | `#07805a` | `#3ddc97` |
| Navy (text, dark surfaces) | `#0e1a2f` | light text on dark navy |
| Accent orange (small highlights, call to action) | `#f59e0b` | same |
| Page background | `#f5faf7` | deep navy-green |

Rules:
- Every colour is a variable. No colour is written directly in a component.
- Dark mode is designed, not inverted. Check contrast in both.
- Status colours (success, warning, error) are separate from the brand accent and always come with an icon and a label.
- Orange is used sparingly.

## Type

- Headings: Plus Jakarta Sans
- Text: Inter
- Bangla: Hind Siliguri
- Digits are always English digits (1,500).
- Use a fixed scale, comfortable line spacing, about 65 characters per line.

## Layout and motion

- Must work at 390 px width and on desktop. No horizontal page scroll.
- Respect `prefers-reduced-motion`: no auto-rotating or moving things for those users.
- Animation is calm: gentle fade and slide on scroll, the money-journey animation, auto-rotating "How it works". One thing at a time.
- Visible keyboard focus, real buttons and links, alt text on images.

## Landing page sections (order)

1. Hero with a browser and phone mockup
2. Trust strip
3. Counters: visitors, registered users, verified users, completed deals (real numbers only)
4. The problem (without a middleman) and the solution
5. "How it works" interactive steps
6. Money journey animation
7. What you can trade
8. Safety rules and prohibited items
9. Fee calculator (reads the fee from admin settings)
10. Recent deals and reviews (real, masked names; show an empty state while there are none)
11. FAQ
12. Contact (real Telegram, WhatsApp, Facebook links, still to be provided)
13. Call to action and footer

**No fake data in production.** The prototypes show sample deals and counters marked "নমুনা". The real site must not.

## Copy tone

- Bangla in everyday spoken style, "আপনি". Short, direct sentences.
- Say what happens: "টাকা পাঠিয়েছেন? TrxID দিন।" not system words.
- Errors say what went wrong and how to fix it. No blame.
- Every text lives in `lang/bn` and `lang/en`.

## Charts (admin and public)

Chart.js. One axis only (no dual axis). Tooltips on hover. A table view for accessibility. Colours from the tokens, not from the series index alone, and never rely on colour only.
