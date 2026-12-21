/**
 * Content for the "GDS Representation Services" section.
 * Ported in full from the legacy hotel_gds_frontend PHP pages (gds.php, gds_representation_services.php, ...).
 */

export type GdsBlock =
  | { type: "p"; text: string }
  | { type: "heading"; text: string }
  | { type: "list"; title?: string; items: string[] }
  | { type: "note"; text: string }
  | {
      type: "provider";
      name: string;
      region?: string;
      intro: string;
      items?: string[];
      outro?: string;
      link?: { label: string; href: string };
    }
  | { type: "stats"; title?: string; rows: [string, string][] }
  | { type: "tags"; title?: string; items: string[]; dense?: boolean }
  | { type: "image"; src: string; alt: string }
  | { type: "contact"; email: string; text: string };

export interface GdsPageConfig {
  slug: string;
  title: string;
  subtitle?: string;
  blocks: GdsBlock[];
}

type ProviderBlock = Extract<GdsBlock, { type: "provider" }>;

const AMADEUS_PROVIDER: ProviderBlock = {
  type: "provider",
  name: "Amadeus",
  region: "EMEA, Asia-Pacific, Americas",
  intro:
    "Amadeus is a leading global distribution system and technology provider that serves the marketing, sales, and distribution needs of the world's Travel and Tourism Industry. It has a comprehensive data network and database that is among the largest of their kind in Europe, serving more than:",
  items: [
    "217 markets worldwide, over 100 million visitors per month",
    "90,274 travel agency locations",
    "75,284 hotel properties",
    "490 airlines (95% of the world's scheduled airline seats)",
    "29,663 airline sales office locations",
    "22 car rental companies, serving over 36,000 locations",
    "17 cruise lines",
  ],
  outro:
    "As well as other provider groups like ferry and rail services, tour operators and insurance agencies.",
};

const IDS_WEBSITES = [
  "www.1800usahotels.com", "www.aa.com", "www.aboutanyhotel.com", "www.activehotel.com",
  "www.ahotelroom4u.com", "www.aircanada.com", "www.alpharooms.com", "www.americanexpresstravel.com",
  "www.arteuz.com", "www.asia-hotels.com", "www.asiarooms.com", "www.australiahotelroomsplus.com",
  "www.bancotel.com", "www.bed.cz", "www.besthotel.com", "www.bhrc.co.uk", "www.booking.com",
  "www.centralr.com", "www.cng-hotels.com", "www.continental.com", "www.cultuzz.com",
  "www.directrooms.com", "www.discountczechhotels.com", "www.easyhotelfinder.de", "www.ehotel.de",
  "www.etn.co.uk", "www.euro-hotels.com", "www.eurotours.com", "www.expedia.com",
  "www.fastbooking.com", "www.gayres.com", "www.ghrshotels.com", "www.ghotw.com",
  "www.worldwidehotelink.com", "www.worldchoicetravel.com", "www.united.com", "www.venere.com",
  "www.worldres.com", "www.lastminute.com", "www.latebreaks.com", "www.laterooms.com",
  "www.globalhotelindex.com", "www.gta-travel.com", "www.hirners.com", "www.horse21.com",
  "www.hotel2000.de", "www.hotel.de", "www.hoteladvice.com", "www.hotelandtravelindex.com",
  "www.hotelbeds.com", "www.hotelbook.com", "www.hotelclub.net", "www.hotelconnect.com",
  "www.hotelgolf.com", "www.hotelguide.com", "www.hotelhotline.com", "www.hotellocators.com",
  "www.hotelplusportal.com", "www.hotelprovider.com", "www.hotelrooms.com", "www.hotels.com",
  "www.hotelschart.com", "www.hotelsbycity.com", "www.hostelworld.com", "www.hotwire.com",
  "www.hrs.de", "www.chalupyachaty.cz", "www.charming-praguehotels.com", "www.cheapfares.com",
  "www.cheaptickets.com", "www.inthotels.com", "www.interhotel.net", "www.webresint.com",
  "www.weekendcompany.nl", "www.legres.com", "www.leisureplanet.com", "www.lodging.com",
  "www.lowestfare.com", "www.mbetravel.com", "www.mobiltravelguide.com", "www.motylek.com",
  "www.mytravelguide.com", "www.nethotels.com", "www.nwa.com", "www.octopus.com",
  "www.onlinehotels.cz", "www.orbitz.com", "www.placestostay.com", "www.priceline.com",
  "www.ratestogo.com", "www.resortsgreathotels.com", "www.splendia.com", "www.superbreak.com",
  "www.tobook.com", "www.transhotels.com", "www.trav.com", "www.travco.co.uk", "www.travel.com",
  "www.travelhero.com", "www.travelnow.com", "www.travelocity.com", "www.traveltoday.com",
  "www.travelweb.com", "www.tripadvisor.com", "www.tourico.com", "www.turbotrip.com",
  "www.twinroom.com", "www.wotif.com", "www.zuji.com",
];

const PEGASUS_PARTNERS = [
  "ase.net", "citysearch.com", "etravnet.com", "travelnow.com", "wildcardsystems.com",
  "hagglewithus.com", "all-hotels.com", "cnntraveller.com", "expedia.com", "allresnet.com",
  "coair.com", "event411.com", "aexp.com", "dallas.com", "ebookit.com", "asiatravelmart.com",
  "deckchair.com", "ffs.com", "b-there.com", "bahn.de", "budgethotels.com", "kds-travel.com",
  "getawayquick.com", "hotellocators.com", "e-travel.com", "gogolftravel.com", "keysystem.com",
  "nextag.com", "hotelnet.com", "lastminute.com", "opengrid.com", "superfare.com",
  "lvholidays.com", "orbitz.com", "tablet.com", "lodging.com", "page-moy.co.uk",
  "thomascook.com", "lowestfare.com", "passkey.com", "travelbond.com", "mic-tds.com",
  "pova.com", "neatgroup.com", "revelex.com", "travelhero.com", "traveltoday.net",
  "nexion.com", "wyntrac.com", "floridasbeach.com", "travelscape.com", "whistler.com",
  "travelstore.com", "turbotrip.com", "travelweb.com", "iderive.com", "iapa.com",
  "hotelzon.com", "hotelrooms.com", "hrs.com", "justbookit.com", "hotel.co.uk",
  "travelsavings.com",
];

const WORLDSPAN_PARTNERS = [
  "1st Choice Travel Services - UK", "1st Western Air Travel - UK", "2000 Travel Management - UK",
  "21st Century", "24K.com (Carlson 24K)", "800 Ideas.com", "AAC", "Adaytum Software", "Aeros Travel",
  "Aeroworld", "AGAT", "Air Tickets Direct", "Air Travel Guide", "Airstop", "Airtrade",
  "Alternative Travel & Holiday AG", "America West Distribution Ctr.", "American Airlines Distribution Ctr.",
  "Amerigroup Corporation", "AMEX/AXI Project", "Anixe", "Anixe Yahoo", "AOL", "Aqua Software",
  "Arrow Tours", "Auctionfares.com", "Bell South", "Bigsave Travel", "Biztravel.com",
  "Biztravel.com/Concorde Travel", "Biztravel.com/Global Ctr", "Blue Moon", "Blue Sky Travel",
  "Budget Rent A Car", "Carlisle Companies", "Carlson Companies, Inc.", "Carlson Wagonlit Travel/Travel Now",
  "Ceridian", "CETT", "Charter Manufacturing Company, Inc.", "Cheapfares.com", "CIBA Vision Corporation",
  "Class Travel", "CompuServe Travelshopper", "Concorde Travel/Expedia", "Continental Airlines",
  "Continental Airlines (Expedia)", "Continental General Tire, Inc.", "Continental/UK", "Core Technology",
  "Cross Information", "CTS", "Data Distributions", "Dates & Destinations (Internet Booking Product)",
  "Deckchair", "Deckchair (Datacenter)", "Degriftour/Reductour", "Delta Distribution Ctr",
  "Digital Mobility (LOI)", "Disney Holiday", "DL Private Label for Travelshopper", "Dow", "Dream Ticket",
  "E-Travel", "E-Travel/Second SID", "Ebookers", "Ekonsol", "Ektelis", "Enclaves des Mundo",
  "Engelhard Corporation", "Equifax", "Ericsson (LOI)", "Euro Terminal", "Expedia",
  "Expedia & Expedia - Global Travel Sol", "Expedia - Canada", "Expedia - Carlson", "Expedia - France",
  "Expedia - Travelscape", "Expedia @ TRX Fulfillment Services / Atlanta",
  "Expedia @ TRX Fulfillment Services / Orangeburg", "Expedia @ TRX Fulfillment Services / Parkersburg",
  "Expedia @ TRX Fulfillment Services / Tacoma", "Expedia AT OF & 4YD Tktg",
  "Expedia AT OFS & Expedia Tktg for 4YD", "Expedia Ltd - Europe & Expedia UK", "Expedia MTT - AMEX",
  "Expedia Private Label", "Expedia Private Label - Mainframe", "Expedia Private Label - Tandem",
  "Expedia Project / ST", "Expedia Test", "Expedia US (Master customer number)",
  "Express Tours R. G. 1981 Ltd.", "Ezoory Kikar", "FairAir.com", "Fare1.com", "Federal Home Loan Bank",
  "Federated Department Stores", "FedEx (by DPD)", "Fellowship of Christian Athletes", "FHC Health Systems",
  "Flightworld Ltd.", "Fly Any Way", "Flynow", "Franklin Covey", "FTI Tourtik", "Gateway /MAGATOP",
  "Getthere.com", "Getthere.com at Exodus", "Global Reservation System", "Globalfares.com", "Gobundle.com",
  "Gradient/Air One", "Gradient/KLM - France", "Gradient/KLM - UK", "Hands On", "Henda Trading & Travel",
  "Hermis", "Hospital Travel Service", "Humana", "I.S.T.C.", "ICG/tara", "Idea Center", "Iderive",
  "Idiomas & Aventuras", "Ihrpreis.de", "Ikon Office Solutions", "Impact Travel (Continental Expedia)",
  "IMR Global", "International Mission Board", "Internet Booking Product", "Issta.com", "ITA Software",
  "J.M. Family Enterprises, Inc.", "Jet Web/Equant", "Jetspan", "Jetspan (Bookit!)", "Kilroy",
  "Lodging.com", "Lodging.com / Internetwork Publish. Co.", "Lycos UK", "MBT Travel", "Media General, Inc.",
  "Media Tourstik", "Mediabit/Muchoviaje", "Metro Travel / Concorde Travel", "Modis Professional Services",
  "Motorola", "Motorola (LOI)", "Mr. Jet", "Mr. Ticket", "National Car Rental", "Neat Group", "Neopoint",
  "Newark Travel Management - UK", "Next", "Non-stop USA", "Norfolk Southern Corporation",
  "Northwest Airlines", "Northwest IBE/Cybersavers", "Northwest Internet", "Northwest Private Label for Travel",
  "Northwest Worldweb", "Northwest Worldweb Prepor", "Northwest Worldweb/Canada", "Northwest Worldweb/Denmark",
  "Northwest Worldweb/Finland", "Northwest Worldweb/France", "Northwest Worldweb/Germany",
  "Northwest Worldweb/Italy", "Northwest Worldweb/Japan", "Northwest Worldweb/Norway",
  "Northwest Worldweb/Singapore", "Northwest Worldweb/Spain", "Northwest Worldweb/Sweden",
  "Northwest Worldweb/Switzerland", "Northwest Worldweb/UK", "Northwest Worldweb/United",
  "Northwest Worldweb/Venezuela", "Nouvelle Frontieres", "Novus", "Now Bookit.com", "Nporta",
  "NW Direct CSR:NS10344-Topas", "O'Conners Travel", "Optimus Pascal", "Orbitz", "Orbitz/Exodus",
  "Orbitz/Novo", "OTC", "Plus Reiser", "Polaris Industries Inc.", "Portimar", "Powerflyer.com",
  "Preview Vacations Bargain", "Priceline", "Priceline - Call Tech", "Priceline - PRC Margate",
  "Priceline / Exodus", "Priceline / Novus", "Priceline 2ND sid", "Priceline Hot Site",
  "Priceline Travel, Inc.", "Priceline.com (Master customer number)", "Priceline/CallTech",
  "Priceline/ESupportNow", "Rank Xerox/Amex", "ReducTour", "Reed Elsevier, Inc.", "Reisewelt",
  "Rejse feber", "Reseseber", "Rombrandt", "Roper Industries, Inc.", "Rug Doctor L.P.",
  "SABRE Business Travel", "Seagate Technology", "Search Dice", "Servicemaster",
  "Sight-n-Sound Software Inc.", "Site 59 at Exodus Communications", "Site 59", "Sky Tours", "Skydeals",
  "Skyways", "SSR Travel", "Star Travel", "Symix Systems Inc.", "Synchrologic", "Syncor International",
  "The Home Depot", "The IAMS Company", "TheStoreMaker.com", "Thomas Cook", "Thyssen Krupp AG", "TMV Tours",
  "Travel City", "Travel Discounters", "Travel Inc - IBE / WI AA & CompuServe - Res", "Travel Inc.",
  "Travel Now", "Travel Outlet", "Travel Savers Group", "Travel Select", "Travel Vision", "Travel Window",
  "Travelgate International", "Traveller Corner", "Travelnet", "Travelot.com", "Travelstore", "Travelware",
  "TRIARC Restaurant Group, Inc.", "TRX Fulfillment Services", "TRX Fulfillment Services / 24K Travel",
  "TRX Fulfillment Services / Atlanta", "TRX Fulfillment Services / Big Vine", "TRX Fulfillment Services / CO.OL.",
  "TRX Fulfillment Services / DL MYOBT", "TRX Fulfillment Services / Korean Air",
  "TRX Fulfillment Services / Milton", "TRX Fulfillment Services / Parkersburg",
  "TRX Fulfillment Services / Value America", "TRX Technology Services", "TW Specials", "TWA Distribution Ctr",
  "TWA IBE", "TWA WorldPerks (Green Lane Co. Ltd.)", "Unisys Corp.", "United Airlines", "UnitedHealth Group",
  "US Airways", "Via World Network", "Via World Network - NW Part", "Via World Travel", "Vinet",
  "Virgin Travelstore", "VTI Services, LP", "Web Ventures", "Wilamette Industries",
  "World Travel Direct / Fare One", "WTP/TTG-OFS Trip Mgr 2-TT", "Xmax Corporation", "Xtra Online", "Zolong",
];

export const GDS_PAGES: Record<string, GdsPageConfig> = {
  gds: {
    slug: "/gds",
    title: "Introduction of GDS Representation Services & Global Distribution System",
    subtitle: "Seamless connectivity between your hotel CRS and worldwide travel agent terminals",
    blocks: [
      {
        type: "p",
        text: "Any hotel or property can be booked electronically by travel agents if it's connected to the global distribution system (GDS) that travel agents around the world use to book airlines, rental cars and hotels.",
      },
      {
        type: "p",
        text: "The hotel can connect to the GDS and Internet Distribution Sites (IDS) by signing on with HotelsGDS.com. Creating and maintaining connections to each of the four GDS can be very costly for a hotel company. For that reason, the majority of the world's largest hotel companies have opted to connect to HotelsGDS.com.",
      },
      {
        type: "p",
        text: "HotelsGDS.com creates and maintains the connections to the GDS and IDS on behalf of the hotel. HotelsGDS.com offers \"seamless connectivity\" between the GDS and the hotel central reservations system through its GDS Seamless Interface.",
      },
      {
        type: "p",
        text: "This allows travel agents to \"search and shop\" for the right hotel room on a real-time basis.",
      },
      {
        type: "p",
        text: "For travel agents using the GDS, HotelsGDS.com' Seamless Interface solves today's basic incompatibility between the GDS and the hotel central reservation systems. GDS can typically store only a limited number of standard room types and rates, whereas hotel central reservation systems can store literally hundreds of different room types and rates.",
      },
      {
        type: "p",
        text: "HotelsGDS.com' GDS Seamless Interface gives travel agents access to the hotel company's most accurate and complete database: the hotel's own central reservation database.",
      },
      {
        type: "list",
        items: [
          "HotelsGDS.com Distribution Service is linked to all major global distribution systems.",
          "The GDS connects more than 450,000 travel agency reservation terminals throughout the world.",
          "HotelsGDS.com systems operate 24 hours a day, seven days a week, all year.",
          "Booking and availability messages are transmitted through the HotelsGDS.com switch in typically less than a second.",
        ],
      },
      { type: "image", src: "/assets/gds/crs.jpg", alt: "HotelsGDS CRS & Global Distribution Architecture" },
    ],
  },

  gds_representation_services: {
    slug: "/gds_representation_services",
    title: "GDS Representation Services for Hotels",
    subtitle: "Performance-based distribution for independent hotels, resorts, and chains",
    blocks: [
      {
        type: "p",
        text: "We make the best in next generation seamless reservation technology available to property owners of resorts, chains, and owners of boutique and all Independent Hotels and Motels.",
      },
      {
        type: "p",
        text: "With us you have a seamless connection to Sabre, Worldspan, Galileo, and Amadeus Global Distribution Systems, and to the Pegasus Internet Distribution System. With an easy to use maintenance account, accessed directly through the Internet (no software download required), you can easily make real time updates to rates and room inventory, and add or remove room types and rate plans, all with a few mouse-clicks. These changes will take place in thousands of websites and travel agency systems worldwide in just seconds.",
      },
      {
        type: "p",
        text: "Instant Confirmed Reservations are the key to staying competitive in today's travel marketplace. Now not only can you have this ability through the GDS and Internet distribution channels, but from your own website as well, with the Hotel Website Booking Engine!",
      },
      {
        type: "p",
        text: "The Website Booking Engine can be easily integrated into your website, and is fully synchronized with the GDS and Internet. Customers no longer have to send an e-mail and wait for hours to hear a reply. They can check availability and make a booking right then and there!",
      },
      {
        type: "p",
        text: "The fees are entirely performance based, so you pay nothing until you have received a booking and the guest has stayed, paid, and is on his or her way.",
      },
      {
        type: "p",
        text: "We charge only a small percent of each booking. The GDS systems have a fee per booking which we bill to you on their behalf, along with the systems fee. The Travel Agent or Website where the booking is made will expect 10%. Your travel agent commissions are processed by the automated processing system on a single invoice at 1%. Control of your income is important, and that's why we leave it to you. You collect the money from the guest when they arrive, and will only pay commissions once they've departed.",
      },
      {
        type: "p",
        text: "Each reservation will be transmitted by e-mail (and/or you can see in your control panel any bookings/reservations made) with the customer's name, arrival and departure dates, room and rate booked, and a credit card number and expiration date to guarantee their stay (and to be used for deposit or cancellation fees). The Travel Agency or Website information is also transmitted (address, phone, fax and e-mail).",
      },
      {
        type: "p",
        text: "Reservations! That is what is most important to you, and that is what we will produce for you. And as stated, there is no long term obligation, so you have nothing to lose by giving our service a try!",
      },
      {
        type: "p",
        text: "We provide access to the GDS / ADS markets, resulting in increased reservations to independent accommodations worldwide. These properties include independently owned and operated Resorts, Hotels, Motels and Inns. An optional Website Booking Engine is available: a fully integrated booking engine for your property website, seamlessly connected to your GDS maintenance account. This allows one control point for rates and availability.",
      },
    ],
  },

  major_global_distibution_system: {
    slug: "/major_global_distibution_system",
    title: "Global Distribution Systems (GDS)",
    subtitle: "Reach 99% of global travel agents across Sabre, Galileo, Amadeus & Worldspan",
    blocks: [
      {
        type: "p",
        text: "Global Distribution Systems (GDS) are reservation systems used by travel agents to book their air, hotel and car reservations. HotelsGDS.com seamlessly connects you to the leading global distribution systems - Sabre, Galileo, Amadeus and Worldspan - through the Pegasus Switch. These GDS channels can help you reach 99% of all global travel agents.",
      },
      { ...AMADEUS_PROVIDER, link: { label: "Amadeus Distribution List", href: "/Amadeus_Distribution_List" } },
      {
        type: "provider",
        name: "Galileo",
        region: "EMEA, Americas, Asia-Pacific",
        intro:
          "Galileo International is a diversified global technology leader. Its core business is providing electronic global distribution services for the travel industry through its computerized reservation systems, leading-edge products and innovative internet-based solutions. It also is a value-added distributor of travel inventory dedicated to supporting its travel agencies and corporate customers, and through them, expanding traveler choice. Currently, the company is connected to:",
        items: [
          "49,000 travel agencies in 116 countries in approximately 43,000 locations",
          "70,000 hotel properties",
          "450+ airlines",
          "52 low cost carriers",
          "23 car rental companies",
        ],
        outro: "And a wide array of tour operators and cruise lines across the world.",
        link: { label: "Galileo Distribution List", href: "/Galileo_Distribution_List" },
      },
      {
        type: "provider",
        name: "Sabre",
        region: "EMEA, Americas, Asia-Pacific",
        intro:
          "Sabre is a leading provider of technology for the Travel Industry. It provides a broad range of innovative products that enable travel e-commerce and services, and enhance airline, supplier and travel agency operations and their ability to serve the traveler. Sabre connects to:",
        items: [
          "50,000+ travel agencies, travel suppliers, Fortune 500 companies and travel websites in locations around the world",
          "Approximately 77,000 hotel properties",
          "400 airlines",
          "32 car rental companies",
          "11 cruise lines",
          "35 railroads",
          "220 tour operators",
        ],
        outro: "And a wide array of tour operators and cruise lines across the world.",
        link: { label: "Sabre Distribution List", href: "/Sabre_Distribution_List" },
      },
      {
        type: "provider",
        name: "Worldspan",
        region: "EMEA, Americas, Asia-Pacific",
        intro:
          "Worldspan is the global leader in Web-based travel e-commerce and a foremost provider of travel technologies and services for thousands of travel-related companies worldwide, including airlines, travel suppliers, travel agencies, Web sites and corporations. Worldspan transforms global travel distribution and transaction processing with industry-leading fares, pricing, shopping and booking technologies, enabling travel companies to reduce costs, increase productivity and build revenues. Worldspan provides worldwide electronic distribution of travel information and is currently connected to:",
        items: [
          "21,000 travel agencies in nearly 90 countries and territories",
          "Approximately 421 airlines",
          "210 hotel companies, 40 car rental companies",
          "39 tour and vacation operators",
          "44 special travel service suppliers",
        ],
        link: { label: "Worldspan Distribution List", href: "/Worldspan_Distribution_List" },
      },
    ],
  },

  internet_distribution_system: {
    slug: "/internet_distribution_system",
    title: "Internet Distribution System (IDS)",
    subtitle: "Distribute your hotel inventory across 2,000+ online travel portals",
    blocks: [
      {
        type: "p",
        text: "The Internet Distribution Systems (IDS) are a combination of online travel agents, travel portals, travel search engines/directories, online hotel consolidators and airline websites that offer online travel reservation to travelers. HotelsGDS.com in association with Pegasus enables you to list your hotel inventory on Expedia, Orbitz, Priceline, Lastminute.com and 2,000 other travel websites easily.",
      },
      {
        type: "provider",
        name: "Expedia",
        intro:
          "Expedia, Inc. powered by Pegasus has merchant and opaque model rates. Its customers are veteran online users and savvy online shoppers. This provides you with a compelling advertising opportunity. Expedia offers:",
        items: [
          "Expert Searching and Pricing (ESP) technology that allows customers to dynamically build complete trips that combine flights, Expedia® Special Rate (ESR) hotels and other lodging, ground transportation, and destination activities.",
          "ESR properties enjoy prominent placement on Expedia websites, and the listing is enhanced with thorough content including descriptions, attributes and photographs.",
          "Rates, restrictions and inventory can be easily viewed and modified online through Expedia's extranet tool.",
          "Exclusive promotions can be conducted, especially during holidays.",
        ],
      },
      {
        type: "provider",
        name: "Travelocity",
        intro:
          "Travelocity by Sabre is one of the top three websites in the US. It gives preference to Merchant Program (Net Rate) hotel partners, so to achieve a high ranking it is necessary to participate in this program. Travelocity offers:",
        items: [
          "Travelocity is the exclusive distribution partner for AOL and Yahoo Travel, therefore by participating in the Travelocity Merchant Program your property will automatically gain presence on the Yahoo Travel and AOL Travel websites.",
          "If you choose to participate in Travelocity's Site59/Last Minute Deals Program, your property can drive incremental revenue through the sale of distressed inventory as part of a last minute package.",
          "Hotels can get additional exposure by purchasing marketing programs in the form of banners, email and other integrated placements. This cost is based on a CPM model (cost per thousand impressions).",
        ],
      },
      {
        type: "provider",
        name: "CNN Traveller",
        intro:
          "CNN Traveller differs from other travel websites as it targets a specialized core market. It launched the first-ever multi-platform marketing campaign promoting the benefits of staying at a CNN Partner Hotel to Business Travellers around the world. This can prove to be an indirect form of advertising for hotels, as this campaign runs across two mediums – print and television. CNN Traveller offers:",
        items: [
          "A network of leading hotels that guarantee their guests can stay in touch with the news while travelling.",
          "Comprehensive information about the leading hotels connected to the CNN network, including special offers from some of the best-known hotel groups in the world.",
          "A supporting trade advertising campaign that promotes the benefits of a multi-platform hotel marketing package to hotel groups and hoteliers.",
        ],
      },
      {
        type: "provider",
        name: "Hotels.com",
        intro:
          "Hotels.com powered by Expedia is the largest specialized internet booking service for discount accommodations worldwide. It is among the top 10 travel websites, visited by more than 10,000 people every day. Hotels.com offers:",
        items: [
          "Discount hotels in major cities across the US.",
          "A large range of last minute hotel deals and reservations.",
          "Hotels for special events and rates for sold out dates.",
        ],
      },
      {
        type: "list",
        title: "Advantages of listing in Internet Distribution System",
        items: [
          "It is an effective and easy way to place your hotel on the Internet market.",
          "The Internet market is available 7 days a week, 24 hours a day.",
          "It is extensively used by travel agents and travel websites.",
          "It allows you to implement an online distribution strategy - offering your inventory to new online distribution channels is an effective method to capture new market share.",
          "Most of them are multi-lingual. Your property will be presented in 2 up to 21 major international languages.",
        ],
      },
      { type: "tags", title: "More Internet Distribution Systems", items: IDS_WEBSITES, dense: true },
    ],
  },

  Pegasus_Distribution: {
    slug: "/Pegasus_Distribution",
    title: "List of Pegasus Distribution",
    subtitle: "Global OTA, portal, and corporate booking network powered by Pegasus Switch",
    blocks: [
      {
        type: "p",
        text: "Through Pegasus distribution connectivity, your hotel gains instant visibility across leading travel portals, airline booking engines, and corporate travel platforms worldwide. Below is the list of Pegasus distribution partners your property is connected to through HotelsGDS.com.",
      },
      { type: "tags", title: "Pegasus Distribution Partners", items: PEGASUS_PARTNERS, dense: true },
    ],
  },

  hotel_property_management_services: {
    slug: "/hotel_property_management_services",
    title: "Hotel Property Management System",
    subtitle: "Web-based single-image inventory PMS integrated directly with our CRS",
    blocks: [
      {
        type: "p",
        text: "Our interface technology allows you to connect your property management system with our CRS. The two-way interface enables you to send data (i.e. rate and availability) to our CRS, and receive reservations into your property management system. (Not available in all countries.)",
      },
      {
        type: "p",
        text: "In addition, we have developed our own web-based PMS - fully integrated with our CRS.",
      },
      {
        type: "p",
        text: "With our PMS, we offer a Web-based Property Management System (PMS) with single-image inventory, operating traditional CRS and PMS functions from one central database.",
      },
      {
        type: "p",
        text: "Our PMS is a very cost-effective and low-maintenance tool for managing reservations. There are no costly hardware, software or regular upgrade investments involved, like with traditional server-based software solutions. All you need is a browser and Internet access.",
      },
      { type: "note", text: "*Our PMS is currently available for Indian markets." },
    ],
  },

  website_booking_engine: {
    slug: "/website_booking_engine",
    title: "Website Booking Engine",
    subtitle: "Convert your website lookers into direct bookers",
    blocks: [
      {
        type: "p",
        text: "Your website is a key component in your online marketing strategy. Our booking-engine will help you convert your website lookers into bookers.",
      },
      {
        type: "p",
        text: "In fact, many of our customers receive as many or even more bookings through our booking-engine on their website than through the network of our online distribution channels.",
      },
      {
        type: "p",
        text: "Our booking-engine can be easily integrated in your hotel website, and provides you with the functionality to sell the same offers on your website as in the other distribution channels, and/or tailor offers exclusively available on your website.",
      },
      {
        type: "p",
        text: "In addition, we also offer a web-service that provides your webmaster with the functionality to build your own booking-engine based on our technology. The ideal solution if you want to fully integrate your booking-engine with the look & feel of your website.",
      },
    ],
  },

  ta_commission_process: {
    slug: "/ta_commission_process",
    title: "Travel Agent Commission Processing",
    subtitle: "Streamlined global travel agent commission reconciliation",
    blocks: [
      {
        type: "p",
        text: "Reconciling and paying travel agent commissions can be a time consuming task. Yet, paying travel agents on time is a great way to increase online bookings.",
      },
      {
        type: "p",
        text: "Simplify travel agency commission payments by utilizing our travel agent commission processing service to pay travel agent commissions on a timely basis and reduce costs.",
      },
      {
        type: "p",
        text: "We consolidate commissionable transaction information and make it available to you for review and update as necessary. Once we receive your approval, your commissions are then centrally dispersed to travel agents around the world in their local currencies.",
      },
    ],
  },

  consortia_rfp_program: {
    slug: "/consortia_rfp_program",
    title: "Consortia & RFP Program",
    subtitle: "Win high-value corporate and travel agency consortia business",
    blocks: [
      {
        type: "p",
        text: "With our consortia program you can increase your travel agent bookings by offering negotiated rates to travel agent consortias.",
      },
      {
        type: "p",
        text: "Our consortia program provides access to an automated, time-saving RFP response program that aggregates information and disseminates it to consortia decision makers.",
      },
      {
        type: "p",
        text: "What's more, we work with you to optimize your use of RFP response tools, ensuring that you meet strict submission deadlines and effectively implement your rates and inventory in our CRS.",
      },
      {
        type: "image",
        src: "/assets/gds/Consortia_Programmes_Participation.jpg",
        alt: "Consortia Programmes Participation",
      },
    ],
  },

  channel_management_system: {
    slug: "/channel_management_system",
    title: "Channel Management System",
    subtitle: "Update rates, availability, and allotments across all channels from one place",
    blocks: [
      {
        type: "p",
        text: "We know that managing multiple extranets can be time consuming and prone to errors. HotelsGDS.com offers a solution to this ever growing problem with our channel management software. This software allows a property to update rates, availability, allotments and minimum stays across multiple channels using a centralized online application, all without any additional monthly fees.",
      },
      {
        type: "p",
        text: "Able to handle net and commissionable rate websites, and with an ever expanding control network, our channel management software can reduce your overhead costs, increase inventory accuracy, and reduce the need for training on multiple distribution sites.",
      },
      { type: "heading", text: "Distribution Network" },
      { type: "image", src: "/assets/gds/Channel_Management_System.jpg", alt: "Channel Management Distribution Network" },
    ],
  },

  revenue_management_system: {
    slug: "/revenue_management_system",
    title: "Revenue Management System",
    subtitle: "Data-driven pricing and inventory allocation strategies",
    blocks: [
      {
        type: "list",
        title: "Revenue Management can help hotels to:",
        items: [
          "Assess future consumer behaviour under dynamically changing market conditions.",
          "Determine the most effective way to price and allocate inventories to reach each and every future consumer.",
          "Communicate this data instantaneously to hotel distribution outlets.",
          "Serve as a decision-support system for operational functions, such as pricing, reservations and marketing.",
          "While information technology is a key part of revenue management, it is more important to first establish sound Revenue Management principles and cohesive managerial structures and to abide by them, and then evaluate and invest in decision support tools and systems that will fit into those processes.",
        ],
      },
      {
        type: "list",
        title: "In General:",
        items: [
          "Ensure rates are bookable for a rolling 12 months.",
          "Ensure you have retail rate choices that are competitive for both the business and leisure customers - use fencing or rules to keep business customers paying the appropriate price point and leisure at a competitive price point.",
          "Create packages that make sense for your market and analyse production to ensure the packages are meeting the needs of the customer segment - if they are not buying, is it marketing related or not the right package elements?",
          "Negotiated rates should be loaded for 15 months to avoid rates going \"dark\" during the RFP and/or acceptance process - and proposed rates pre-loaded during the RFP process.",
          "Room cost analysis to determine profitability of different sources of bookings.",
          "Is your guarantee/cancel policy competitive? Shop your competitors to ensure you are not too lax or too restrictive with your general policies.",
          "Ensure the guarantee and cancel policies are consistent across channels and websites.",
          "Ensure front desk agents are trained to overcome the question of \"is there a lower rate available?\" at check in to avoid rate trade down.",
        ],
      },
      {
        type: "contact",
        email: "info@hotelsgds.com",
        text: "For assistance and strategic advice on: rate planning and availability; rate structure, both corporate and leisure; positioning in the market place; developing travel agent relationships; maximising returns; corporate rate loading and RFPs; and consortia development, please contact us at",
      },
    ],
  },

  "Seamless-Intregration": {
    slug: "/Seamless-Intregration",
    title: "Seamless Integration",
    subtitle: "Two-way web-service integration with your PMS and legacy systems, built on OTA standards",
    blocks: [
      {
        type: "p",
        text: "In addition to its extensive customization capabilities, the GDS Hotels Pvt. Ltd CRS can also be easily integrated with your other legacy systems, like property management, marketing or operational solutions.",
      },
      {
        type: "p",
        text: "Based on our web-service technology, you can transfer information two-way between your respective system and our CRS: rates and availability from your property management system to the GDS Hotels Pvt. Ltd CRS for onward distribution, and reservations from the GDS Hotels Pvt. Ltd CRS right into your property management system.",
      },
      {
        type: "p",
        text: "The GDS Hotels Pvt. Ltd CRS is built on the Open Travel Alliance (OTA) technology standards, ensuring that your interface investments are compatible today and in the future.",
      },
      {
        type: "list",
        title: "Seamless integration is available with:",
        items: [
          "Amadeus Seamless Integration",
          "Galileo Seamless Integration",
          "Sabre Seamless Integration",
          "Worldspan Seamless Integration",
        ],
      },
    ],
  },

  Amadeus_Distribution_List: {
    slug: "/Amadeus_Distribution_List",
    title: "Amadeus Distribution List",
    subtitle: "Global travel agencies and corporate platforms connected via Amadeus GDS",
    blocks: [AMADEUS_PROVIDER],
  },

  Galileo_Distribution_List: {
    slug: "/Galileo_Distribution_List",
    title: "Galileo Distribution List",
    subtitle: "Global agencies and suppliers connected via Galileo International",
    blocks: [
      {
        type: "p",
        text: "Galileo GDS - The story of Galileo International begins in 1971 when Chicago-based United Airlines introduced the Apollo® computer reservation system (CRS) for use in their own offices. 1987 marked the incorporation in England and Wales of The Galileo Company Ltd in response to the growing demand for CRS automation in Europe. In 1993, The Galileo Company Limited and The Covia Partnership combined to create the world's first global CRS. The company continues to grow from strength to strength.",
      },
      {
        type: "p",
        text: "Galileo International has its headquarters in Rosemont, a suburb of Chicago, USA. The company's Development and Data Centers are located in Englewood, near Denver, Colorado. Other regional offices are located in Windsor (UK), Dubai and Hong Kong. The company has approximately 2,600 staff.",
      },
      { type: "heading", text: "Core products" },
      {
        type: "p",
        text: "Galileo offers services to both travel agents and other travel suppliers.",
      },
      { type: "heading", text: "Company growth rate" },
      {
        type: "p",
        text: "From 1996 - 2000, Galileo recorded consistent EGDS revenue growth, from US$1,104m to US$1,560m. Galileo's distribution revenues have grown at a compound annual rate of approximately 12 percent over the past 5 years.",
      },
      {
        type: "list",
        title:
          "Galileo expects to deliver full-year revenue growth in the range of 10 to 12 percent, and EPS growth of between 7 to 9 percent. There are a number of areas that will help Galileo achieve this, including:",
        items: [
          "Natural growth of the travel industry (5-6% outside the U.S., 3-4% within the U.S.)",
          "New account wins",
          "Galileo's telecommunications subsidiary, Quantitude, which is expected to contribute significantly to revenue and earnings growth ($300 million revenue run rate by end of year, $1 billion in 3-5 years)",
          "Internet initiatives will be a source of incremental revenue",
          "Sales of other products and services, such as marketing data and advertising, will also contribute to revenue growth",
        ],
      },
      {
        type: "stats",
        title:
          "Market share (by geographical area) - Galileo determines market share based on airline bookings using MIDT marketing data provided by the four GDS:",
        rows: [
          ["Middle East & Africa", "75%"],
          ["Europe", "Just over 30%"],
          ["Asia Pacific", "Just over 50%"],
          ["Latin America", "Approx. 12%"],
          ["North America", "Just over 25%"],
        ],
      },
      {
        type: "p",
        text: "Galileo also has 37% of the entire EMEA market. Barring Latin America, Galileo is either first or second in the regions around the world.",
      },
      {
        type: "stats",
        title: "Worldwide summary and statistics",
        rows: [
          ["Distribution countries", "107"],
          ["Locations connected to the system (excluding satellite ticket printer locations)", "41,200"],
          ["Terminals connected to the system", "173,300"],
          ["Airline vendors", "511"],
          ["Airline direct links", "257"],
          ["Car rental vendors", "39"],
          ["Car rental inside links", "23"],
          ["Hotel vendors", "224"],
          ["Hotel properties", "46,046"],
          ["Hotel inside links", "198"],
          ["Hotel inside availability links", "138"],
          ["Tour operators", "368"],
          ["Cruise lines", "9"],
          ["Fare quotes per year (GlobalFares)", "Over 1 billion"],
        ],
      },
    ],
  },

  Sabre_Distribution_List: {
    slug: "/Sabre_Distribution_List",
    title: "Sabre Distribution List",
    subtitle: "Powering approximately 40% of worldwide travel reservations",
    blocks: [
      {
        type: "p",
        text: "Sabre.com - The Sabre® system was an American Airlines investment, first installed on two IBM 7090 computers in 1960 to combine a passenger name record with a seat inventory. Widening its scope to encompass other airlines and offer a growing portfolio of technology products, Sabre expanded into Canada in 1983, and Europe in 1985.",
      },
      {
        type: "p",
        text: "In 1996 it launched Travelocity.com into the online travel arena, and 1998 saw the establishment of a joint venture with ABACUS to serve the Asia/Pacific travel market. Headquartered in Southlake, Texas, the company has approximately 7,000 employees in 45 countries. In 2001 the company reported revenues of $2.1 billion.",
      },
      {
        type: "list",
        title:
          "Sabre has four main business units: Travel Marketing and Distribution, Airline Solutions, Consulting and Emerging Businesses. Key facts include:",
        items: [
          "More than $75 billion in travel booked annually",
          "Approximately 40% of all reservations made in the world are processed through the Sabre system",
          "More than 400 million bookings made annually",
          "50 million reservations housed in the system, approximately 1.25 million daily",
          "Offers travel services from more than 440 airlines, more than 50,000 hotel properties, more than 50 car rental companies, railroads, tour operators, ferry companies, cruise lines, travel insurance agencies, events vendors, limousines and ground transportation",
        ],
      },
      {
        type: "p",
        text: "Sabre owns Travelocity.com and GetThere.com, the world's leading provider of Web-based travel reservation systems for corporations and travel suppliers. It is an S&P 500 company, traded on the New York Stock Exchange (NYSE: TSG); more information is available at www.sabre.com.",
      },
    ],
  },

  Worldspan_Distribution_List: {
    slug: "/Worldspan_Distribution_List",
    title: "Worldspan Distribution List",
    subtitle: "Travel agencies and e-commerce booking partners connected via Worldspan",
    blocks: [
      {
        type: "p",
        text: "Worldspan provides global electronic travel distribution to leading online travel agencies, corporate travel networks, airlines and regional agencies worldwide. Below are the services and partners connected through the Worldspan network.",
      },
      { type: "tags", title: "Worldspan Services & Partners", items: WORLDSPAN_PARTNERS, dense: true },
    ],
  },
};
