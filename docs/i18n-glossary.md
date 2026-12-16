# KaajBondhu — i18n Terminology Glossary (EN · বাংলা · हिन्दी)

**Phase:** 8 — Inclusive UX (`docs/phases/08-inclusive-ux.md`)
**Status:** FIXED — these are the canonical terms. Mass translation (bn/hi) follows this glossary; any new key must use these terms.
**Sign-off:** machine-draft translations in `lang/{bn,hi}.php` are drafts ONLY. A human reviewer must sign off against this glossary before any launch claim (§8.2 of the phase brief). AI cannot self-approve.

---

## 1. Rules

1. **Key language is English.** Keys are stable, namespaced (`nav.*`, `find.*`, `wd.*`…), never translated.
2. **Brand stays "KaajBondhu"** in every locale (never transliterated in UI chrome; prose may add a gloss on first mention).
3. **`₹` + Western digits** in all locales (wage clarity decision, phase 8). No Bengali/Hindi numerals in UI.
4. **Place names transliterate** in bn/hi prose (Debra → দেবড়া / देबड़ा; Paschim Medinipur → পশ্চিম মেদিনীপুर / पश्चिम मेदिनीपुर).
5. **Safety wording is never softened.** Translations must carry the same imperative weight (e.g. "never touch live wires" → কখনও লাইভ তারে হাত না দিন / कभी लाइव तार को न छुएँ).
6. **Legal bodies (terms/privacy paragraphs) stay English** by scope decision — only headings/TOC are translated (§Scope).
7. `{token}` placeholders must be preserved exactly in every locale (enforced by `tools/preview/i18ncheck.mjs`).

---

## 2. Core UI chrome

| Concept | EN | বাংলা | हिन्दी |
|---|---|---|---|
| Site name | KaajBondhu | KaajBondhu | KaajBondhu |
| Home (nav) | Home | হোম | होम |
| Find Workers | Find Workers | কর্মী খুঁজুন | कर्मी खोजें |
| AI Assistant | AI Assistant | এআই সহকারী | एआई सहायक |
| Become a Worker | Become a Worker | কর্মী হন | कर्मी बनें |
| Dashboard | Dashboard | ড্যাশবোর্ড | डैशबोर्ड |
| Log In / Log out | Log In / Log out | লগ ইন / লগআউट | लॉग इन / लॉगआउट |
| Register | Register | নিবন্ধন করুন | निबंधन करें |
| Search | Search | খুঁজুন | खोजें |
| Filters / Apply | Filters / Apply Filters | ফিল্টার / ফিল্টার প্রয়োগ করুন | फ़िल्टर / फ़िल्टर लागू करें |
| Clear All | Clear All | সব মুছুন | सब साफ़ करें |
| View profile | View profile | প্রোফাইল দেখুন | प्रोफ़ाइल देखें |
| Contact | Contact | যোগাযোগ | संपर्क |
| Save / Saved | Save / Saved | সংরক্ষণ / সংরক্ষিত | सहेजें / सहेजा गयা |
| Language switcher label | Language | ভাষা | भाषा |
| Skip to main content | Skip to main content | মূল কন্টেন্টে যান | मुख्य सामग्री पर जाएँ |

## 3. Trades & services (category overlay — `cat.*`, `catdesc.*`)

| EN | বাংলা | हिन्दी |
|---|---|---|
| Agriculture | কৃষি | कृषि |
| Carpenter | কাঠমিস্ত্রি | बढ़ई |
| Cleaning | পরিচ্ছন্নতा | सफ़ाई |
| Construction Labour | নির্মাণ শ্রমিক | निर्माण मजदूर |
| Electrician | বিদ্যুৎমিস্ত্রি | इलेक्ट्रीशियन |
| Mason | মিস্ত্রি | मिस्त्री |
| Mechanic | মেকানিক | मैकेनिक |
| Painter | রংমিস্ত্রি | पेंटर |
| Plumber | প্লাম্বার | प्लम्बर |
| Other | অন্যান্য | अन्य |

DB `categories` rows stay English (display source of truth); `cat.*`/`catdesc.*` are the display overlay and must match this table.

## 4. Availability & wages

| Concept | EN | বাংলা | हिन्दी |
|---|---|---|---|
| Available / Not available | Available / Not available | উপলব্ধ / অনুপলব্ধ | उपलब्ध / अनुपलब्ध |
| Partially available | Partially available | আংশিকভাবে উপলব্ধ | आंशिक रूप से उपलब्ध |
| Not updated (no data) | Not updated | আপডেট করা হয়নি | अपडेट नहीं किया गयা |
| Not confirmed yet | Not confirmed yet | এখনো নিশ্চিত হয়নি | अभी पुष्टि नहीं हुई |
| Daily Wage | Daily Wage (₹/day) | দৈনিক মজুরি (₹/দিন) | दैनिक मजदूरी (₹/दिन) |
| Expected wage | Expected Daily Wage | প্রত্যাশিত দৈনিক মজুরি | अपेक्षित दैनिक मजदूरी |
| per day suffix | `/ day` | `/ দিন` | `/ दिन` |
| Experience (n years) | {exp} years experience | {exp} বছরের অভিজ্ঞতा | {exp} वर्ष का अनुभव |
| Flexible hours | Flexible | নমনীয় | लचीला |
| Today's availability | Today's Availability · {date} | আজকের উপলব্ধতা · {date} | आज की उपलब्धता · {date} |

## 5. Request & contact statuses

| EN | বাংলা | हिन्दी |
|---|---|---|
| Draft | খসড়া | प्रारूप |
| Submitted | জমা দেওয়া হয়েছে | जमा किया गयা |
| Accepted | গৃহীত | स्वीकृत |
| Declined | প্রত্যাখ্যাত | अस्वीकृত |
| Expired | মেয়াদোত্তীর্ণ | समाप्त |
| In Progress | চলছে | प्रगति में |
| Completed | সম্পন্ন | पूर्ण |
| Cancelled | বাতিল | रद्द |

## 6. Safety & trust

| EN | বাংলা | हिन्दी |
|---|---|---|
| Verified / Pending Verification | যাচাইকৃত / যাচায় অপেক্ষমাণ | सत्यापित / सत्यापन प्रतीक्षित |
| Demo profile (fictional) | ডেমো প্রোফাইল (কাল্পনিক) | डेमो प्रोफ़ाइल (काल्पनिक) |
| Safety Disclaimer | নিরাপত্তা দায়মুক্তি | सुरक्षा अस्वीकरण |
| No ads · No trackers · Privacy-first | কোনো বিজ্ঞাপন নেই · কোনো ট্র্যাকার নেই · গোপনীয়তা প্রথम | कोई विज्ञापन नहीं · कोई ट्रैकर नहीं · गोपनीयता पहले |
| Report Profile | প্রোফাইল রিপোর্ট | प्रोफ़ाइल रिपोर्ट |

Report-reason fixed terms: `reason.exact` এই নির্দিষ্ট কর্মী পাওয়া যাচ্ছে না / यह विशिष्ट कर्मी नहीं मिल रहा · `reason.wrong_trade` ভুল পেশা/ক্যাটাগরি / गलत पेशा/श्रेणी · `reason.fake_profile` কাল্পনিক প্রোফাইলের মতো / काल्पनिक प्रोफ़ाइल जैसा · `reason.abusive_behaviour` অসভ্য বা রুক্ষ আচরण / अभद्र या रूखा व्यवहार · `reason.demo_confusion` বিভ্রান্তিকর ডেমো তথ্য / भ्रामक डेमो जानकारी · `reason.other` অন্যান্য / अन्य.

## 7. AI assistant

| EN | বাংলা | हिन्दी |
|---|---|---|
| Greeting | Namaskar! … | नमस्कार! … |
| Thinking state | Assistant is processing | সহকারী প্রক্রিয়া করছে | सहायक प्रोसेस कर रहा है |
| Safety Precaution: | নিরাপত্তা সতর্কতা: | सुरक्षा सावधानी: |
| not configured (server notice) | …not configured on this server… (must contain the English phrase "not configured" in EN — functional.mjs asserts it) | …কনফিগার করা নেই… | …कॉन्फ़िगर नहीं है… |
| Need Professional Help? | পেশাদার সাহায্য দরকার? | पेशेवर मदद चाहिए? |

AI reply language: the assistant replies in the user's input language (EN/BN/HI passthrough — phase 7). bn/hi spot-check sample log lives in the phase-8 delivery record.

## 8. Dates & months

- `kb_format_date`/`kb_format_datetime` render locale short month names via `months.short` (bn: জানু ফেব্রু মার্চ…; hi: जन फ़र मार्च…), Western digits kept.
- Weekday/full month names in prose: use the same short forms; do not invent alternate spellings.

## 9. Changelog

| Date | Change |
|---|---|
| 2026-12-16 | Initial glossary fixed (phase 8). bn/hi dictionary drafts generated against it; awaiting human reviewer sign-off. |
