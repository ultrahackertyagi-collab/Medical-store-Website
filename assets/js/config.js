/* =====================================================================
   ⭐ अपनी दुकान की जानकारी यहीं भरें — यहीं से सब अपडेट होता है
   सारी जानकारी सीधे इस फ़ाइल से आती है, HTML बदलने की ज़रूरत नहीं।
   (यह नमूना डेटा है — अपनी असली जानकारी से बदल दें)
   ===================================================================== */
window.STORE_CONFIG = {
  name: "आगरा मेडिकल स्टोर",
  nameEn: "Agra Medical Store",
  tagline: "आपकी सेहत, हमारी ज़िम्मेदारी",

  phone: "+91 98765 43210",                 // कॉल नंबर (दुकान का)
  whatsapp: "919876543210",                 // व्हाट्सऐप नंबर (देश कोड सहित, + के बिना)
  email: "care@agramedicalstore.example",
  address: "मेन रोड, नज़रबाग, आगरा, उत्तर प्रदेश — 282001",
  mapsUrl: "https://www.google.com/maps/search/?api=1&query=Agra+Medical+Store+Nazarbag+Agra",

  proprietor: "मोहन लाल अग्रवाल",        // लाइसेंसधारी / मालिक का नाम

  licenses: {
    retail:    { no: "20B/UP/AGRA/000123", validTill: "2029-03-31" },  // खुदरा (Retail) ड्रग लाइसेंस
    wholesale: { no: "21B/UP/AGRA/000123", validTill: "2029-03-31" }   // थोक (Wholesale) ड्रग लाइसेंस — नहीं है तो null कर दें
  },
  licenseIssuedBy: "औषधि नियंत्रक संगठन, उत्तर प्रदेश (Drug Control Organisation, U.P.)",
  licenseCopy: "assets/img/license-placeholder.svg",   // लाइसेंस की साफ़ फोटो/स्कैन यहीं रखें

  pharmacist: {
    name: "राजेश कुमार शर्मा",
    regNo: "25341",                        // रजिस्ट्रेशन नंबर
    council: "उत्तर प्रदेश फार्मेसी परिषद (Uttar Pradesh Pharmacy Council)",
    duty: "सोमवार – शनिवार, सुबह 9:00 बजे से रात 9:00 बजे तक",
    photo: "assets/img/pharmacist-placeholder.svg"   // पासपोर्ट साइज़ फोटो यहीं रखें
  },

  // दुकान का समय — days: रविवार = 0, सोमवार = 1 … शनिवार = 6
  hours: [
    { days: [1, 2, 3, 4, 5, 6], open: "09:00", close: "21:30" },  // सोमवार – शनिवार
    { days: [0],                open: "10:00", close: "14:00" }    // रविवार
  ],

  emergencyNote: "आपातकाल में तुरंत 108 एम्बुलेंस पर कॉल करें या नज़दीकी अस्पताल जाएँ।",

  grievance: {
    phone: "+91 98765 43210",
    email: "shikayat@agramedicalstore.example",
    note: "शिकायत के निपटान के लिए 7 दिन के भीतर समाधान का प्रयास किया जाता है। संतुष्ट न हों तो जिला औषधि नियंत्रक अधिकारी (District Drug Control Officer), आगरा से संपर्क कर सकते हैं।"
  },

  // ⭐ हस्पताल की फार्मेसी (hospital pharmacy) हैं तो यह true करें —
  // तब "क्रय मूल्य एवं विक्रय मूल्य" का अलग section दिख जाएगा।
  showPriceTransparency: false,

  stockFile: "data/stock.json"   // साप्ताहिक स्टॉक अपडेट की फ़ाइल
};
