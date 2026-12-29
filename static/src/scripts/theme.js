/*!
 ** Project:      Curato
 ** Author:       Rithvik Podduturi
 ** Author URI:   https://rithvik.me
 ** ------------------------------------
 */

import ui from './utils/ui';
import panels from './utils/panels';
import chrome from './modules/chrome';
import explore from './modules/explore';

// Panels
panels.init();

// UI
ui.init();

// Chrome (Ctrl+K search, Light/Dark toggle)
chrome.init();

// Explore Directory live filter & pagination
explore.init();
