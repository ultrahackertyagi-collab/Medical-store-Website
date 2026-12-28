/* =====================================================================
   ⭐ YOUR STORE DETAILS — edit this single file
   All information on the site comes from here — no need to touch the HTML.
   (This is sample data — replace with your real details)
   ===================================================================== */
window.STORE_CONFIG = {
  name: "Agra Medical Store",
  subtitle: "Retail & Wholesale Drug Store",
  tagline: "Your health, our responsibility",

  phone: "+91 98765 43210",                 // Store call number
  whatsapp: "919876543210",                 // WhatsApp number (with country code, without +)
  email: "care@agramedicalstore.example",
  address: "Main Road, Nazarbag, Agra, Uttar Pradesh — 282001",
  mapsUrl: "https://www.google.com/maps/search/?api=1&query=Agra+Medical+Store+Nazarbag+Agra",

  proprietor: "Mohan Lal Agrawal",         // License holder / owner name

  licenses: {
    retail:    { no: "20B/UP/AGRA/000123", validTill: "2029-03-31" },  // Retail drug license
    wholesale: { no: "21B/UP/AGRA/000123", validTill: "2029-03-31" }   // Wholesale drug license — set to null if you don't have one
  },
  licenseIssuedBy: "Drug Control Organisation, Uttar Pradesh",
  licenseCopy: "assets/img/license-placeholder.svg",   // Put a clear photo/scan of the license here

  pharmacist: {
    name: "Rajesh Kumar Sharma",
    regNo: "25341",                        // Registration number
    council: "Uttar Pradesh Pharmacy Council",
    duty: "Monday – Saturday, 9:00 AM to 9:00 PM",
    photo: "assets/img/pharmacist-placeholder.svg"   // Put passport-size photo here
  },

  // Store hours — days: Sunday = 0, Monday = 1 ... Saturday = 6
  hours: [
    { days: [1, 2, 3, 4, 5, 6], open: "09:00", close: "21:30" },  // Monday – Saturday
    { days: [0],                open: "10:00", close: "14:00" }    // Sunday
  ],

  emergencyNote: "In an emergency, call 108 ambulance or go to the nearest hospital immediately.",

  grievance: {
    phone: "+91 98765 43210",
    email: "shikayat@agramedicalstore.example",
    note: "We aim to resolve complaints within 7 days. If you are not satisfied, you may also contact the District Drug Control Officer, Agra."
  },

  // ⭐ Hospital pharmacy? Set this to true —
  // a separate "Purchase Price vs Selling Price" section will appear.
  showPriceTransparency: false,

  stockFile: "data/stock.json",   // Weekly stock update file

  // Admin panel (admin.html) — SHA-256 hash of the login PIN.
  // Default PIN: 1234  (change it: login to admin panel → Store Details →
  // "Change PIN" → download the new config.js)
  adminPinHash: "03ac674216f3e15c761ee1a5e255f067953623c8b388b4459e13f978d7c846f4"
};
