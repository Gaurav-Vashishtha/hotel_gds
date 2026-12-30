/** Temporary feature switches for sections disabled "for now" (code and data are kept). */

/** Hotel microsite Packages section (nav link, home section, packages page listing). */
export const SHOW_MICROSITE_PACKAGES = false as boolean;

/**
 * GDS promotion across the whole site: header "GDS Services for Hotels" button, top-strip tagline,
 * footer "GDS Representation" link, microsite "GDS Services" link. The /gds pages themselves still exist.
 */
export const SHOW_GDS = false as boolean;

/**
 * Hotel logos on the website (microsite header, "Our Other Hotels", hotel cards). While false, cards use the
 * hotel's slider photo (or the default placeholder) instead of the logo.
 */
export const SHOW_HOTEL_LOGO = false as boolean;
