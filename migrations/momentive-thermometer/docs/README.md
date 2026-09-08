# Momentive Thermometer - Documentation

This directory contains comprehensive documentation for the Momentive Thermometer plugin.

---

## 📚 Available Documentation

### [Implementation Summary](./IMPLEMENTATION-SUMMARY.md)
**Complete guide to HubSpot integration enhancement**

Contains:
- ✅ Complete implementation details
- ✅ All fields tracked (18 total)
- ✅ Step-by-step data flow
- ✅ Testing examples
- ✅ Usage guide for marketing teams
- ✅ Troubleshooting guide

**Version:** 1.4.0
**Last Updated:** 2026-02-12

---

## 🆕 What's New in v1.4.0

### Fundraising Fields
- Goal Amount → HubSpot `fundraising_goal`
- Amount Raised → HubSpot `funds_raised`

### UTM Tracking
- All 5 UTM parameters captured from URL or cookies
- `utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, `utm_content`

### Ad Platform Tracking
- Google Ads: `gclid` + `hs_google_click_id`
- Facebook Ads: `fbclid`
- Microsoft/Bing Ads: `msclkid`

---

## 🚀 Quick Start

### For Developers
Read: [IMPLEMENTATION-SUMMARY.md](./IMPLEMENTATION-SUMMARY.md)
- Technical implementation details
- Code locations and changes
- Security and validation info

### For Marketing Teams
Read: [IMPLEMENTATION-SUMMARY.md - Usage Guide](./IMPLEMENTATION-SUMMARY.md#-usage-guide-for-marketing-team)
- How to create trackable campaign URLs
- Examples for Google Ads, Facebook, Email
- Reporting capabilities in HubSpot

---

## 📊 What Gets Tracked

**Total Fields:** 18 fields sent to HubSpot

**User Info (6):**
- First Name, Last Name, Email, Organization, Phone, Demo Request

**Fundraising (2):**
- Goal Amount, Amount Raised

**UTM Parameters (5):**
- Source, Medium, Campaign, Term, Content

**Ad Tracking (5):**
- Google Click ID (gclid)
- HubSpot Google Click ID
- Facebook Click ID (fbclid)
- Microsoft Click ID (msclkid)

---

## 🔍 Troubleshooting

**Issue:** Fields not appearing in HubSpot
- Check that custom fields exist in HubSpot properties
- Review HubSpot Logs in WordPress Admin > Thermometer

**Issue:** UTM not tracking
- Ensure cookies are enabled
- Check browser console for errors

**Issue:** gclid not working
- Enable Google Ads auto-tagging
- Verify URL contains gclid parameter

---

## 📝 Version History

| Version | Date | Changes |
|---------|------|---------|
| 1.4.0 | 2026-02-12 | Enhanced HubSpot integration with fundraising and tracking fields |
| 1.3.0 | - | Initial HubSpot integration |

---

**Plugin:** Momentive Thermometer
**Current Version:** 1.4.0
**Last Updated:** 2026-02-12
