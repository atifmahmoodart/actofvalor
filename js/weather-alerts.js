// Weather Alerts and Current Weather for Cobb County, GA
// Uses National Weather Service public data (no API key required)
(function() {
  'use strict';
  
  // Determine base path for API calls
  function getBasePath() {
    const path = window.location.pathname;
    if (path === '/' || path === '/index.html' || (path.endsWith('/index.html') && path.split('/').filter(Boolean).length <= 1)) {
      return '';
    }
    const segments = path.split('/').filter(Boolean);
    const depth = segments.length - (segments[segments.length - 1] === 'index.html' ? 1 : 0);
    return depth > 0 ? '../'.repeat(depth) : '';
  }
  
  const basePath = getBasePath();
  
  // Cobb County, GA coordinates
  const COBB_COUNTY_LAT = '33.9526';
  const COBB_COUNTY_LON = '-84.5500';
  
  // NWS alerts RSS feed (no API key required)
  const NWS_RSS_URL = 'https://alerts.weather.gov/cap/wwaatmget.php?x=GAC057&y=0';
  const FALLBACK_RSS_URL = 'https://alerts.weather.gov/cap/wwaatmget.php?x=GAC057&y=1';
  
  // NWS current conditions (no API key required)
  const NWS_CURRENT_URL = `https://api.weather.gov/points/${COBB_COUNTY_LAT},${COBB_COUNTY_LON}`;
  
  // Create weather alert popup
  function createWeatherAlertBanner() {
    const popup = document.createElement('div');
    popup.id = 'weather-popup';
    popup.className = 'weather-popup';
    popup.setAttribute('role', 'alert');
    popup.setAttribute('aria-live', 'polite');
    return popup;
  }
  
  // Clean HTML content in XML to fix malformed tags
  function cleanHtmlInXml(xmlText) {
    // Fix common HTML issues that break XML parsing
    return xmlText
      // First, fix broken img tags where attribute might be malformed
      // Pattern: <img...undles/path.png"></div> - missing attribute name or broken quote
      // Fix cases where path appears without proper src=" attribute
      .replace(/<img([^>]*?)([a-zA-Z0-9_\/\.-]+\.(png|jpg|jpeg|gif|svg))["']\s*>/gi, '<img$1 src="$2" />')
      // Fix broken img tags where there's a path followed by quote and closing tag
      .replace(/<img([^>]*?)([a-zA-Z0-9_\/\.-]+\.(png|jpg|jpeg|gif|svg))["']\s*><\/div>/gi, '<img$1 src="$2" />')
      // Fix attributes that start without a name (like =value) - remove them
      .replace(/<(\w+)([^>]*?)\s+=\s*["']([^"']*)["']/g, '<$1$2')
      // Fix broken attribute patterns where there's text that looks like a path but no attribute name
      // Pattern: <img...text/path.png"> - add src= before the path
      .replace(/<img([^>]*?)([^=<>"']*?[\/\\][^=<>"']*?\.(png|jpg|jpeg|gif|svg))["']/gi, '<img$1 src="$2"')
      // Fix attributes missing opening quote: src=value" should be src="value"
      .replace(/(\w+)=([^"'\s>]+)["']/g, function(match, attrName, value) {
        // Only fix if it looks like a valid attribute name and value
        if (/^[a-zA-Z][a-zA-Z0-9_-]*$/.test(attrName) && value.length > 0) {
          return attrName + '="' + value + '"';
        }
        return match;
      })
      // Fix attributes with spaces in the name (invalid XML) - remove the space
      .replace(/(\w+)\s+(\w+)=/g, '$1$2=')
      // Fix broken attributes - remove unescaped quotes in attribute values
      // Fix patterns like src="path\" or src='path\' where quote is escaped incorrectly
      .replace(/(\w+)=["']([^"']*)\\(["'])/g, '$1="$2&quot;')
      // Fix attributes with unescaped quotes in the middle
      .replace(/(\w+)=["']([^"']*)"([^>]*?)>/g, function(match, attrName, value, rest) {
        // If there's a quote in the value, escape it
        const fixedValue = value.replace(/"/g, '&quot;').replace(/'/g, '&apos;');
        return attrName + '="' + fixedValue + '"' + rest + '>';
      })
      // Fix attributes that might have spaces in attribute names (invalid XML)
      .replace(/(\w+)\s+(\w+)=/g, '$1 $2=')
      // Fix escaped quotes in attributes (like src="path\" />)
      .replace(/\\"/g, '&quot;')
      .replace(/\\'/g, '&apos;')
      // Fix img tags that aren't self-closed (most common issue)
      // Match <img...> that doesn't end with /> or have /> before >
      .replace(/<img([^>]*?)(?:\s*\/)?>/gi, function(match, attrs) {
        // Clean up any backslashes in attributes
        attrs = attrs.replace(/\\/g, '');
        // Fix any unescaped quotes in attributes
        attrs = attrs.replace(/(\w+)=["']([^"']*)"([^"'>]*?)["']/g, function(attrMatch, name, val, rest) {
          return name + '="' + val.replace(/"/g, '&quot;') + rest + '"';
        });
        // Ensure all attributes are properly quoted
        attrs = attrs.replace(/(\w+)=([^"'\s>]+)(?=\s|>)/g, '$1="$2"');
        // If it already has / at the end, keep it; otherwise add it
        if (match.trim().endsWith('/>')) {
          return '<img' + attrs + ' />';
        }
        // Remove any trailing > and add />
        return '<img' + attrs + ' />';
      })
      // Fix br tags
      .replace(/<br([^>]*?)(?:\s*\/)?>/gi, function(match, attrs) {
        return match.trim().endsWith('/>') ? match : '<br' + attrs + ' />';
      })
      // Fix hr tags
      .replace(/<hr([^>]*?)(?:\s*\/)?>/gi, function(match, attrs) {
        return match.trim().endsWith('/>') ? match : '<hr' + attrs + ' />';
      })
      // Fix input tags
      .replace(/<input([^>]*?)(?:\s*\/)?>/gi, function(match, attrs) {
        return match.trim().endsWith('/>') ? match : '<input' + attrs + ' />';
      })
      // Fix meta tags
      .replace(/<meta([^>]*?)(?:\s*\/)?>/gi, function(match, attrs) {
        return match.trim().endsWith('/>') ? match : '<meta' + attrs + ' />';
      })
      // Fix link tags
      .replace(/<link([^>]*?)(?:\s*\/)?>/gi, function(match, attrs) {
        return match.trim().endsWith('/>') ? match : '<link' + attrs + ' />';
      })
      // Remove invalid closing tags for self-closing elements
      .replace(/<\/img>/gi, '')
      .replace(/<\/br>/gi, '')
      .replace(/<\/hr>/gi, '')
      .replace(/<\/input>/gi, '')
      .replace(/<\/meta>/gi, '')
      .replace(/<\/link>/gi, '')
      // Fix specific pattern: <img...></div> should be <img... />
      .replace(/<img([^>]*?)><\/div>/gi, '<img$1 />')
      // Fix pattern where img is followed by closing div on same line
      .replace(/<img([^>]*?)>\s*<\/div>/gi, '<img$1 />')
      // Remove any attributes with invalid characters in names
      .replace(/(\w+)\s*=\s*["']([^"']*)["']/g, function(match, attrName, value) {
        // Only keep valid attribute names (alphanumeric, dash, underscore)
        if (!/^[a-zA-Z][a-zA-Z0-9_-]*$/.test(attrName)) {
          return ''; // Remove invalid attributes
        }
        return match;
      })
      // Final pass: remove or fix any remaining malformed img tags
      // If an img tag has unquoted attributes or invalid structure, try to fix it or remove it
      .replace(/<img([^>]*?)>/gi, function(match, attrs) {
        // Check if attributes look valid (have proper = and quotes)
        // If there's an unquoted value or broken structure, try to fix it
        if (attrs && !attrs.match(/=\s*["']/)) {
          // No proper attributes found, might be malformed
          // Try to extract any image path and create a proper src attribute
          const pathMatch = attrs.match(/([a-zA-Z0-9_\/\.-]+\.(png|jpg|jpeg|gif|svg))/i);
          if (pathMatch) {
            return '<img src="' + pathMatch[1] + '" />';
          }
          // If we can't fix it, remove the tag entirely
          return '';
        }
        return match;
      })
      ;
  }
  
  // Fix XML entities before parsing
  function fixXmlEntities(xmlText) {
    // More robust approach: protect valid entities first, then escape all remaining ampersands
    // This handles all edge cases including malformed entities
    // Use very unique placeholders that won't appear in real content
    const PLACEHOLDER_PREFIX = '\uE000'; // Private Use Area character (invalid in XML)
    const ENTITY_PLACEHOLDER = PLACEHOLDER_PREFIX + 'ENT';
    const NUM_PLACEHOLDER = PLACEHOLDER_PREFIX + 'NUM';
    const HEX_PLACEHOLDER = PLACEHOLDER_PREFIX + 'HEX';
    
    try {
      return xmlText
        // First, protect valid named entities (like &amp;, &lt;, &gt;, etc.)
        .replace(/&([a-zA-Z][a-zA-Z0-9]*);/g, ENTITY_PLACEHOLDER + '$1' + PLACEHOLDER_PREFIX)
        // Protect numeric entities (like &#123;)
        .replace(/&#(\d+);/g, NUM_PLACEHOLDER + '$1' + PLACEHOLDER_PREFIX)
        // Protect hexadecimal entities (like &#x1F;)
        .replace(/&#[xX]([0-9a-fA-F]+);/g, HEX_PLACEHOLDER + '$1' + PLACEHOLDER_PREFIX)
        // Now escape ALL remaining ampersands (these are invalid)
        .replace(/&/g, '&amp;')
        // Restore the protected named entities
        .replace(new RegExp(ENTITY_PLACEHOLDER + '([a-zA-Z][a-zA-Z0-9]*)' + PLACEHOLDER_PREFIX, 'g'), '&$1;')
        // Restore numeric entities
        .replace(new RegExp(NUM_PLACEHOLDER + '(\\d+)' + PLACEHOLDER_PREFIX, 'g'), '&#$1;')
        // Restore hexadecimal entities
        .replace(new RegExp(HEX_PLACEHOLDER + '([0-9a-fA-F]+)' + PLACEHOLDER_PREFIX, 'g'), '&#x$1;')
        // Fix any double-encoding that might have occurred
        .replace(/&amp;amp;/g, '&amp;')
        .replace(/&amp;lt;/g, '&lt;')
        .replace(/&amp;gt;/g, '&gt;')
        .replace(/&amp;quot;/g, '&quot;')
        .replace(/&amp;apos;/g, '&apos;')
        .replace(/&amp;#(\d+);/g, '&#$1;')
        .replace(/&amp;#([xX][0-9a-fA-F]+);/g, '&#$1;');
    } catch (e) {
      console.error('Error fixing XML entities:', e);
      // Fallback: simple escape of all ampersands (less safe but won't crash)
      return xmlText.replace(/&/g, '&amp;')
        .replace(/&amp;amp;/g, '&amp;')
        .replace(/&amp;lt;/g, '&lt;')
        .replace(/&amp;gt;/g, '&gt;')
        .replace(/&amp;quot;/g, '&quot;')
        .replace(/&amp;apos;/g, '&apos;');
    }
  }
  
  // Helper function to remove XML declaration (DOMParser doesn't need it)
  function removeXmlDeclaration(xmlText) {
    // Remove XML declaration if present - DOMParser doesn't require it and it can cause errors
    // Handle both single-line and multi-line declarations, with various whitespace patterns
    let cleaned = xmlText;
    // Remove single-line XML declarations
    cleaned = cleaned.replace(/<\?xml\s+[^?>]*\?>\s*/gi, '');
    // Remove multi-line XML declarations
    cleaned = cleaned.replace(/<\?xml[\s\S]*?\?>\s*/gi, '');
    // Remove any remaining XML PI fragments (just in case)
    cleaned = cleaned.replace(/<\?xml[^<]*/gi, '');
    return cleaned.trim();
  }
  
  // Helper function to clean HTML/DOCTYPE from XML content
  function removeHtmlWrapper(xmlText) {
    let content = xmlText;
    
    // AGGRESSIVE DOCTYPE removal - must happen first, before any other processing
    // Remove DOCTYPE declarations in multiple passes to catch all variations
    // Pattern 1: Standard DOCTYPE with closing >
    content = content.replace(/<!DOCTYPE[^>]*>/gi, '');
    // Pattern 2: DOCTYPE that might span multiple lines (non-greedy)
    content = content.replace(/<!DOCTYPE[\s\S]*?>/gi, '');
    // Pattern 3: DOCTYPE without closing > (greedy, match until end of line or next tag)
    content = content.replace(/<!DOCTYPE[^\n<]*/gi, '');
    // Pattern 4: Any remaining DOCTYPE fragments (very aggressive)
    content = content.replace(/<!DOCTYPE.*?(?=<|$)/gis, '');
    // Pattern 5: Remove DOCTYPE keyword and everything after it on the same line
    content = content.split('\n').map(line => {
      if (line.includes('<!DOCTYPE') || line.includes('DOCTYPE')) {
        return ''; // Remove entire line containing DOCTYPE
      }
      return line;
    }).join('\n');
    
    // Remove HTML comments
    content = content.replace(/<!--[\s\S]*?-->/g, '');
    
    // Remove XML processing instructions (including XML declaration)
    content = content.replace(/<\?[^?]+\?>/g, '');
    
    return content.trim();
  }
  
  // Parse RSS/XML feed (Atom format from NWS)
  function parseRSSFeed(xmlText) {
    // Check if the feed has been decommissioned
    if (xmlText.includes('Alerts Decommissioning') || 
        xmlText.includes('alertsdecom') || 
        xmlText.includes('decommissioned')) {
      console.warn('NWS Alerts feed has been decommissioned. Weather alerts unavailable.');
      return [];
    }
    
    // DIRECT EXTRACTION APPROACH: Extract feed content directly, ignoring all HTML/DOCTYPE
    let xmlContent = '';
    
    // Method 1: Try to extract <feed> or <rss> content directly using regex
    const feedMatch = xmlText.match(/<feed[^>]*>[\s\S]*<\/feed>/i) || 
                     xmlText.match(/<rss[^>]*>[\s\S]*<\/rss>/i) ||
                     xmlText.match(/<atom:feed[^>]*>[\s\S]*<\/atom:feed>/i);
    
    if (feedMatch && feedMatch[0]) {
      // Found feed content, use it directly
      xmlContent = feedMatch[0];
      // Remove any DOCTYPE that might be in the extracted content (shouldn't be, but just in case)
      xmlContent = xmlContent.replace(/<!DOCTYPE[^>]*>/gi, '')
                             .replace(/DOCTYPE[^<]*/gi, '');
      // Remove XML declaration if present
      xmlContent = removeXmlDeclaration(xmlContent);
    } else {
      // Method 2: Extract from body if present
      const bodyMatch = xmlText.match(/<body[^>]*>([\s\S]*)<\/body>/i);
      if (bodyMatch && bodyMatch[1]) {
        xmlContent = bodyMatch[1].trim();
        // Try to find feed in body content
        const innerFeedMatch = xmlContent.match(/<feed[^>]*>[\s\S]*<\/feed>/i) || 
                              xmlContent.match(/<rss[^>]*>[\s\S]*<\/rss>/i);
        if (innerFeedMatch) {
          xmlContent = innerFeedMatch[0];
        }
        // Remove XML declaration if present
        xmlContent = removeXmlDeclaration(xmlContent);
      } else {
        // Method 3: Remove everything before first <feed> or <rss>
        const feedStart = xmlText.search(/<(feed|rss|atom:feed)/i);
        if (feedStart > 0) {
          xmlContent = xmlText.substring(feedStart);
          // Find the closing tag
          const feedEnd = xmlContent.search(/<\/(feed|rss|atom:feed)>/i);
          if (feedEnd > 0) {
            xmlContent = xmlContent.substring(0, feedEnd + '</feed>'.length);
          }
          // Remove XML declaration if present
          xmlContent = removeXmlDeclaration(xmlContent);
        } else {
          // Method 4: Try to find entry or item tags (Atom/RSS content without wrapper)
          const entryMatch = xmlText.match(/<entry[^>]*>[\s\S]*<\/entry>/i);
          const itemMatch = xmlText.match(/<item[^>]*>[\s\S]*<\/item>/i);
          
          if (entryMatch || itemMatch) {
            // Found entry/item tags, extract them
          if (entryMatch) {
            // Extract all entries
            const allEntries = xmlText.match(/<entry[^>]*>[\s\S]*?<\/entry>/gi);
            if (allEntries && allEntries.length > 0) {
              xmlContent = '<feed xmlns="http://www.w3.org/2005/Atom">' + 
                          allEntries.join('') + '</feed>';
            }
          } else if (itemMatch) {
            // Extract all items
            const allItems = xmlText.match(/<item[^>]*>[\s\S]*?<\/item>/gi);
            if (allItems && allItems.length > 0) {
              xmlContent = '<rss version="2.0"><channel>' + 
                          allItems.join('') + '</channel></rss>';
            }
          }
          } else {
            // Method 5: Fallback - try to clean the whole thing
            let cleaned = xmlText;
            // Remove DOCTYPE aggressively
            cleaned = cleaned.replace(/<!DOCTYPE[\s\S]*?>/gi, '');
            // Remove HTML tags
            cleaned = cleaned.replace(/<html[^>]*>/gi, '').replace(/<\/html>/gi, '');
            cleaned = cleaned.replace(/<head[^>]*>[\s\S]*<\/head>/gi, '');
            cleaned = cleaned.replace(/<body[^>]*>/gi, '').replace(/<\/body>/gi, '');
            xmlContent = cleaned.trim();
          }
        }
      }
    }
    
    // Final aggressive DOCTYPE removal from extracted content
    xmlContent = xmlContent.split('\n').filter(line => {
      return !line.includes('<!DOCTYPE') && !line.includes('DOCTYPE');
    }).join('\n');
    xmlContent = xmlContent.replace(/<!DOCTYPE[\s\S]*?>/gi, '').replace(/DOCTYPE[^<]*/gi, '');
    // Remove XML declaration from extracted content
    xmlContent = removeXmlDeclaration(xmlContent);
    
    // If the content starts with <html or DOCTYPE was present, try to extract the XML/RSS content
    if (xmlContent.startsWith('<html') || xmlContent.includes('<html') || xmlText.includes('<!DOCTYPE') || xmlText.includes('DOCTYPE')) {
      // Try to find the feed content within HTML wrapper (most common case)
      const feedMatch = xmlContent.match(/<feed[^>]*>[\s\S]*<\/feed>/i) || 
                       xmlContent.match(/<rss[^>]*>[\s\S]*<\/rss>/i) ||
                       xmlContent.match(/<atom:feed[^>]*>[\s\S]*<\/atom:feed>/i);
      if (feedMatch) {
        xmlContent = feedMatch[0];
      } else {
        // Try to extract content from body
        const bodyMatch = xmlContent.match(/<body[^>]*>([\s\S]*)<\/body>/i);
        if (bodyMatch) {
          xmlContent = bodyMatch[1].trim();
        } else {
          // Try to find content between <html> and </html> tags
          const htmlMatch = xmlContent.match(/<html[^>]*>([\s\S]*)<\/html>/i);
          if (htmlMatch) {
            xmlContent = htmlMatch[1].trim();
            // Try to find feed/rss within the extracted content
            const innerFeedMatch = xmlContent.match(/<feed[^>]*>[\s\S]*<\/feed>/i) || 
                                  xmlContent.match(/<rss[^>]*>[\s\S]*<\/rss>/i);
            if (innerFeedMatch) {
              xmlContent = innerFeedMatch[0];
            }
          }
        }
      }
      
      // If we still have HTML tags, try to remove them
      if (xmlContent.includes('<html') || xmlContent.includes('</html>')) {
        // Remove HTML wrapper completely
        xmlContent = xmlContent
          .replace(/<html[^>]*>/gi, '')
          .replace(/<\/html>/gi, '')
          .replace(/<head[^>]*>[\s\S]*<\/head>/gi, '')
          .replace(/<body[^>]*>/gi, '')
          .replace(/<\/body>/gi, '')
          .trim();
        // Remove XML declaration after HTML tag removal
        xmlContent = removeXmlDeclaration(xmlContent);
      }
    }
    
    // Check if we have valid feed content (feed/rss tags OR entry/item tags for Atom/RSS)
    const hasFeedContent = xmlContent && (
      xmlContent.includes('<feed') || 
      xmlContent.includes('<rss') || 
      xmlContent.includes('<entry') || 
      xmlContent.includes('<item')
    );
    
    if (!hasFeedContent) {
      console.error('Could not extract feed content from response');
      // Log a sample for debugging
      const sample = xmlText.substring(0, Math.min(1000, xmlText.length));
      console.error('Response sample (first 1000 chars):', sample);
      return [];
    }
    
    // If we have entry/item but no feed wrapper, try to wrap it
    if ((xmlContent.includes('<entry') || xmlContent.includes('<item')) && 
        !xmlContent.includes('<feed') && !xmlContent.includes('<rss')) {
      // Try to create a minimal feed wrapper (no XML declaration needed)
      if (xmlContent.includes('<entry')) {
        xmlContent = '<feed xmlns="http://www.w3.org/2005/Atom">' + xmlContent + '</feed>';
      } else if (xmlContent.includes('<item')) {
        xmlContent = '<rss version="2.0"><channel>' + xmlContent + '</channel></rss>';
      }
    }
    
    // Remove XML declaration if present (DOMParser doesn't need it and it can cause errors)
    xmlContent = removeXmlDeclaration(xmlContent);
    
    // Clean HTML content to fix malformed tags
    const cleanedXml = cleanHtmlInXml(xmlContent);
    // Fix unescaped entities before parsing
    let fixedXmlText = fixXmlEntities(cleanedXml);
    
    // Remove XML declaration before parsing (DOMParser doesn't need it and it can cause errors)
    fixedXmlText = removeXmlDeclaration(fixedXmlText);
    
    // Final safety check - if DOCTYPE is still present, extract feed again
    if (fixedXmlText.includes('<!DOCTYPE') || fixedXmlText.includes('DOCTYPE')) {
      console.warn('DOCTYPE detected in cleaned content, re-extracting feed');
      const feedOnly = fixedXmlText.match(/<feed[^>]*>[\s\S]*<\/feed>/i) || 
                      fixedXmlText.match(/<rss[^>]*>[\s\S]*<\/rss>/i);
      if (feedOnly && feedOnly[0]) {
        // AGGRESSIVE REMOVAL: Extract only the actual content
        let finalXml = feedOnly[0].trim();
        
        // Find the first real XML tag (feed, rss, or atom:feed)
        const feedTagMatch = finalXml.match(/<(feed|rss|atom:feed)[^>]*>[\s\S]*/i);
        if (feedTagMatch && feedTagMatch.index !== undefined) {
          finalXml = finalXml.substring(feedTagMatch.index);
        } else {
          const firstRealTag = finalXml.search(/<[^?!]/);
          if (firstRealTag > 0) {
            finalXml = finalXml.substring(firstRealTag);
          }
        }
        
        // Final aggressive cleanup: remove ANY processing instructions from the start
        finalXml = finalXml.replace(/^(\s|<\?[^>]*\?>)*/, '');
        finalXml = finalXml.trim();
        
        // Verify it doesn't start with XML declaration
        if (finalXml.toLowerCase().startsWith('<?xml')) {
          const emergencyMatch = finalXml.match(/<(feed|rss|atom:feed|entry|item)[^>]*>/i);
          if (emergencyMatch && emergencyMatch.index !== undefined) {
            finalXml = finalXml.substring(emergencyMatch.index);
          } else {
            const piEnd = finalXml.indexOf('?>');
            if (piEnd > 0) {
              finalXml = finalXml.substring(piEnd + 2).trim();
            }
          }
        }
        finalXml = finalXml.trim();
        
        const parser = new DOMParser();
        const xmlDoc = parser.parseFromString(finalXml, 'text/xml');
        const parseError = xmlDoc.querySelector('parsererror');
        if (!parseError) {
          return parseRSSFeedFromDoc(xmlDoc);
        }
      }
      console.error('Unable to parse feed due to DOCTYPE contamination');
      return [];
    }
    
    // AGGRESSIVE FINAL REMOVAL: Find the actual content and extract ONLY that
    fixedXmlText = fixedXmlText.trim();
    
    // Find the first real XML tag (feed, rss, or atom:feed) - these are the actual content
    const finalFeedMatch = fixedXmlText.match(/<(feed|rss|atom:feed)[^>]*>[\s\S]*/i);
    if (finalFeedMatch && finalFeedMatch.index !== undefined) {
      // Extract everything from the feed/rss tag onwards
      fixedXmlText = fixedXmlText.substring(finalFeedMatch.index);
    } else {
      // Fallback: find first tag that's not a processing instruction
      const firstRealTag = fixedXmlText.search(/<[^?!]/);
      if (firstRealTag > 0) {
        fixedXmlText = fixedXmlText.substring(firstRealTag);
      } else if (firstRealTag === 0 && fixedXmlText.startsWith('<?')) {
        // If it starts with <?, find the next real tag
        const nextRealTag = fixedXmlText.substring(2).search(/<[^?!]/);
        if (nextRealTag > 0) {
          fixedXmlText = fixedXmlText.substring(nextRealTag + 2);
        }
      }
    }
    
    // Final aggressive cleanup: remove ANY processing instructions from the start
    fixedXmlText = fixedXmlText.replace(/^(\s|<\?[^>]*\?>)*/, '');
    fixedXmlText = fixedXmlText.trim();
    
    // Verify it doesn't start with XML declaration - if it does, something is wrong
    if (fixedXmlText.toLowerCase().startsWith('<?xml')) {
      // Emergency: find and extract the first real content tag
      const emergencyMatch = fixedXmlText.match(/<(feed|rss|atom:feed|entry|item)[^>]*>/i);
      if (emergencyMatch && emergencyMatch.index !== undefined) {
        fixedXmlText = fixedXmlText.substring(emergencyMatch.index);
      } else {
        // Last resort: remove everything up to and including the first ?>
        const piEnd = fixedXmlText.indexOf('?>');
        if (piEnd > 0) {
          fixedXmlText = fixedXmlText.substring(piEnd + 2).trim();
        }
      }
    }
    
    fixedXmlText = fixedXmlText.trim();
    
    const parser = new DOMParser();
    const xmlDoc = parser.parseFromString(fixedXmlText, 'text/xml');
    
    // Check for parse errors
    const parseError = xmlDoc.querySelector('parsererror');
    if (parseError) {
      const errorText = parseError.textContent || '';
      console.error('XML Parse Error:', errorText);
      
      // Extract line and column info if available
      const lineMatch = errorText.match(/line (\d+)/i);
      const colMatch = errorText.match(/column (\d+)/i);
      
      if (lineMatch && colMatch) {
        const lineNum = parseInt(lineMatch[1]);
        const colNum = parseInt(colMatch[1]);
        const lines = xmlText.split('\n');
        if (lines[lineNum - 1]) {
          const problemLine = lines[lineNum - 1];
          const context = problemLine.substring(Math.max(0, colNum - 50), Math.min(problemLine.length, colNum + 50));
          console.error('Problem area:', context);
        }
      }
      
      // Try to parse with direct feed extraction (same approach as main function)
      try {
        // DIRECT EXTRACTION: Extract feed content directly, ignoring all HTML/DOCTYPE
        let retryXmlContent = '';
        const feedMatch = xmlText.match(/<feed[^>]*>[\s\S]*<\/feed>/i) || 
                         xmlText.match(/<rss[^>]*>[\s\S]*<\/rss>/i) ||
                         xmlText.match(/<atom:feed[^>]*>[\s\S]*<\/atom:feed>/i);
        
        if (feedMatch && feedMatch[0]) {
          retryXmlContent = feedMatch[0];
        } else {
          const bodyMatch = xmlText.match(/<body[^>]*>([\s\S]*)<\/body>/i);
          if (bodyMatch && bodyMatch[1]) {
            retryXmlContent = bodyMatch[1].trim();
            const innerFeedMatch = retryXmlContent.match(/<feed[^>]*>[\s\S]*<\/feed>/i) || 
                                  retryXmlContent.match(/<rss[^>]*>[\s\S]*<\/rss>/i);
            if (innerFeedMatch) {
              retryXmlContent = innerFeedMatch[0];
            }
          }
        }
        
        // Remove DOCTYPE from extracted content
        retryXmlContent = retryXmlContent.split('\n').filter(line => {
          return !line.includes('<!DOCTYPE') && !line.includes('DOCTYPE');
        }).join('\n');
        retryXmlContent = retryXmlContent.replace(/<!DOCTYPE[\s\S]*?>/gi, '').replace(/DOCTYPE[^<]*/gi, '');
        
        if (!retryXmlContent || (!retryXmlContent.includes('<feed') && !retryXmlContent.includes('<rss'))) {
          throw new Error('Could not extract feed content');
        }
        
        // Remove XML declaration if present (DOMParser doesn't need it)
        retryXmlContent = removeXmlDeclaration(retryXmlContent);
        
        // Clean HTML and fix entities
        const cleanedRetry = cleanHtmlInXml(retryXmlContent);
        let moreFixedXml = fixXmlEntities(cleanedRetry);
        
        // AGGRESSIVE REMOVAL: Find the actual content and extract ONLY that
        moreFixedXml = moreFixedXml.trim();
        
        // Find the first real XML tag (feed, rss, or atom:feed) - these are the actual content
        const retryFeedMatch = moreFixedXml.match(/<(feed|rss|atom:feed)[^>]*>[\s\S]*/i);
        if (retryFeedMatch && retryFeedMatch.index !== undefined) {
          moreFixedXml = moreFixedXml.substring(retryFeedMatch.index);
        } else {
          const firstRealTag = moreFixedXml.search(/<[^?!]/);
          if (firstRealTag > 0) {
            moreFixedXml = moreFixedXml.substring(firstRealTag);
          }
        }
        
        // Final aggressive cleanup: remove ANY processing instructions from the start
        moreFixedXml = moreFixedXml.replace(/^(\s|<\?[^>]*\?>)*/, '');
        moreFixedXml = moreFixedXml.trim();
        
        // Verify it doesn't start with XML declaration
        if (moreFixedXml.toLowerCase().startsWith('<?xml')) {
          const emergencyMatch = moreFixedXml.match(/<(feed|rss|atom:feed|entry|item)[^>]*>/i);
          if (emergencyMatch && emergencyMatch.index !== undefined) {
            moreFixedXml = moreFixedXml.substring(emergencyMatch.index);
          } else {
            const piEnd = moreFixedXml.indexOf('?>');
            if (piEnd > 0) {
              moreFixedXml = moreFixedXml.substring(piEnd + 2).trim();
            }
          }
        }
        moreFixedXml = moreFixedXml.trim();
        
        // If the first fix didn't work, try a different approach
        if (moreFixedXml === fixedXmlText) {
          // The fix was the same, try character-by-character approach for the problematic area
          const retryContent2 = removeHtmlWrapper(xmlText);
          const lines = retryContent2.split('\n');
          if (lineMatch && colMatch) {
            const lineNum = parseInt(lineMatch[1]);
            const colNum = parseInt(colMatch[1]);
            if (lines[lineNum - 1]) {
              // Fix the specific problematic line
              let problemLine = lines[lineNum - 1];
              // Remove DOCTYPE if present
              problemLine = problemLine.replace(/<!DOCTYPE[^>]*>/gi, '');
              // Fix HTML tags first
              problemLine = cleanHtmlInXml(problemLine);
              // Escape any ampersand that's not part of a valid entity
              problemLine = problemLine.replace(/&(?![a-zA-Z][a-zA-Z0-9]*;|#[0-9]+;|#[xX][0-9a-fA-F]+;|$)/g, '&amp;');
              lines[lineNum - 1] = problemLine;
              const retryXml = lines.join('\n');
              // Remove HTML wrapper from the retry XML
              const retryXmlCleaned = removeHtmlWrapper(retryXml);
              const retryCleaned = cleanHtmlInXml(retryXmlCleaned);
              let retryFixed = fixXmlEntities(retryCleaned);
              
              // AGGRESSIVE REMOVAL: Find the actual content and extract ONLY that
              retryFixed = retryFixed.trim();
              
              // Find the first real XML tag (feed, rss, or atom:feed) - these are the actual content
              const charByCharFeedMatch = retryFixed.match(/<(feed|rss|atom:feed)[^>]*>[\s\S]*/i);
              if (charByCharFeedMatch && charByCharFeedMatch.index !== undefined) {
                retryFixed = retryFixed.substring(charByCharFeedMatch.index);
              } else {
                const firstRealTag = retryFixed.search(/<[^?!]/);
                if (firstRealTag > 0) {
                  retryFixed = retryFixed.substring(firstRealTag);
                }
              }
              
              // Final aggressive cleanup: remove ANY processing instructions from the start
              retryFixed = retryFixed.replace(/^(\s|<\?[^>]*\?>)*/, '');
              retryFixed = retryFixed.trim();
              
              // Verify it doesn't start with XML declaration
              if (retryFixed.toLowerCase().startsWith('<?xml')) {
                const emergencyMatch = retryFixed.match(/<(feed|rss|atom:feed|entry|item)[^>]*>/i);
                if (emergencyMatch && emergencyMatch.index !== undefined) {
                  retryFixed = retryFixed.substring(emergencyMatch.index);
                } else {
                  const piEnd = retryFixed.indexOf('?>');
                  if (piEnd > 0) {
                    retryFixed = retryFixed.substring(piEnd + 2).trim();
                  }
                }
              }
              retryFixed = retryFixed.trim();
              const retryDoc = parser.parseFromString(retryFixed, 'text/xml');
              const retryError = retryDoc.querySelector('parsererror');
              if (!retryError) {
                return parseRSSFeedFromDoc(retryDoc);
              }
            }
          }
        }
        
        // Try parsing the more fixed version
        const retryDoc = parser.parseFromString(moreFixedXml, 'text/xml');
        const retryError = retryDoc.querySelector('parsererror');
        if (!retryError) {
          // Success on retry, use the fixed document
          return parseRSSFeedFromDoc(retryDoc);
        } else {
          console.error('Retry parse still failed, returning empty array');
        }
      } catch (e) {
        console.error('Retry parse exception:', e);
      }
      return [];
    }
    
    return parseRSSFeedFromDoc(xmlDoc);
  }
  
  // Extract parsing logic to a separate function
  function parseRSSFeedFromDoc(xmlDoc) {
    
    // Try Atom format first (entry elements)
    let entries = xmlDoc.querySelectorAll('entry');
    
    // If no entries, try RSS format (item elements)
    if (entries.length === 0) {
      entries = xmlDoc.querySelectorAll('item');
    }
    
    const alerts = [];
    
    entries.forEach(entry => {
      const title = entry.querySelector('title')?.textContent || '';
      const summary = entry.querySelector('summary')?.textContent || 
                     entry.querySelector('description')?.textContent || '';
      const link = entry.querySelector('link')?.getAttribute('href') || 
                  entry.querySelector('link')?.textContent || '';
      const updated = entry.querySelector('updated')?.textContent || 
                     entry.querySelector('pubDate')?.textContent || '';
      
      // Try to get severity from CAP namespace or other sources
      let severity = 'Unknown';
      const capSeverity = entry.querySelector('cap\\:severity, severity, *|severity');
      if (capSeverity) {
        severity = capSeverity.textContent || 'Unknown';
      }
      
      // Only show active alerts (not expired)
      if (title && !title.toLowerCase().includes('expired') && !title.toLowerCase().includes('cancelled')) {
        alerts.push({
          title: title,
          summary: summary,
          link: link,
          updated: updated,
          severity: severity
        });
      }
    });
    
    return alerts;
  }
  
  // Get severity color
  function getSeverityColor(severity) {
    const sev = severity.toLowerCase();
    if (sev.includes('extreme')) return '#8b0000';
    if (sev.includes('severe')) return '#dc143c';
    if (sev.includes('moderate')) return '#ff8c00';
    if (sev.includes('minor')) return '#ffd700';
    return '#4682b4';
  }
  
  // Format alert for display in popup
  function formatAlert(alert) {
    const color = getSeverityColor(alert.severity);
    const date = alert.updated ? new Date(alert.updated).toLocaleString() : '';
    
    // Extract location from alert title or summary if available
    let locationText = '';
    const title = alert.title || '';
    const summary = alert.summary || '';
    
    // Try to extract location information
    if (title.toLowerCase().includes('cobb')) {
      locationText = 'Cobb County, GA';
    } else if (title.toLowerCase().includes('georgia') || summary.toLowerCase().includes('georgia')) {
      locationText = 'Georgia';
    } else if (title.toLowerCase().includes('ga')) {
      locationText = 'Georgia';
    }
    
    return `
      <div class="weather-popup-item" style="border-left-color: ${color};">
        <strong class="weather-popup-alert-title">${escapeHtml(alert.title)}</strong>
        ${locationText ? `<div style="font-size: 10px; opacity: 0.8; margin-bottom: 2px;">📍 ${locationText}</div>` : ''}
        ${date ? `<div style="font-size: 10px; opacity: 0.6; margin-bottom: 4px;">${date}</div>` : ''}
        <div class="weather-popup-alert-summary">${escapeHtml(alert.summary.substring(0, 150))}${alert.summary.length > 150 ? '...' : ''}</div>
        ${alert.link ? `<div style="margin-top: 4px;"><a href="${escapeHtml(alert.link)}" target="_blank" rel="noopener" class="weather-popup-link">Detail →</a></div>` : ''}
      </div>
    `;
  }
  
  // Escape HTML
  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }
  
  // Fetch weather alerts using proxy to avoid CORS issues
  async function fetchWeatherAlerts() {
    try {
      // Use server-side proxy to fetch RSS feed
      const proxyUrl = basePath + 'api/weather-proxy.php?url=' + encodeURIComponent(NWS_RSS_URL);
      
      const response = await fetch(proxyUrl, {
        method: 'GET',
        headers: {
          'Accept': 'application/rss+xml, application/xml, text/xml'
        }
      });
      
      if (!response.ok) {
        // Try fallback
        const fallbackUrl = basePath + 'api/weather-proxy.php?url=' + encodeURIComponent(FALLBACK_RSS_URL);
        const fallbackResponse = await fetch(fallbackUrl);
        if (fallbackResponse.ok) {
          const xmlText = await fallbackResponse.text();
          return parseRSSFeed(xmlText);
        }
        throw new Error('Failed to fetch weather alerts');
      }
      
      const xmlText = await response.text();
      
      // Debug: Log first 500 chars to see what we're getting
      if (!xmlText || xmlText.length === 0) {
        console.error('Empty response from weather API');
        return [];
      }
      
      // Check if the service has been decommissioned
      if (xmlText.includes('Alerts Decommissioning') || 
          xmlText.includes('alertsdecom') || 
          xmlText.includes('decommissioned')) {
        console.warn('NWS Alerts service has been decommissioned. Weather alerts are no longer available from this source.');
        return [];
      }
      
      // Check response content type
      const contentType = response.headers.get('content-type') || '';
      if (contentType.includes('text/html') && !xmlText.includes('<feed') && !xmlText.includes('<rss')) {
        console.warn('Response appears to be HTML, not XML feed. The alerts service may have been decommissioned.');
        // Still try to parse in case there's feed content in the HTML
      }
      
      const alerts = parseRSSFeed(xmlText);
      
      return alerts;
    } catch (error) {
      console.error('Error fetching weather alerts:', error);
      // Return empty array on error (don't show banner)
      return [];
    }
  }
  
  // Display weather alerts
  function displayWeatherAlerts(alerts) {
    const popup = document.getElementById('weather-popup');
    if (!popup) return;
    
    // Check if user has already dismissed alerts for today
    const dismissedDate = localStorage.getItem('weather-alert-dismissed');
    const today = new Date().toDateString();
    
    if (dismissedDate === today) {
      console.log('Weather alerts dismissed for today');
      popup.style.display = 'none';
      return;
    }
    
    if (alerts.length === 0) {
      popup.style.display = 'none';
      return;
    }
    
    popup.style.display = 'block';
    popup.innerHTML = `
      <div class="weather-popup-header">
        <div class="weather-popup-title">
          <span>⚠️</span> Weather Alert
        </div>
        <button class="weather-popup-close" aria-label="Close weather alert" id="weather-popup-close">×</button>
      </div>
      <div class="weather-popup-content">
        <div class="weather-popup-items">
          ${alerts.map(formatAlert).join('')}
        </div>
      </div>
      <div class="weather-popup-footer">
        <a href="https://www.weather.gov" target="_blank" rel="noopener" class="weather-popup-link">weather.gov</a>
      </div>
    `;
    
    // Add event listener to close button for "once per day" logic
    setTimeout(() => {
        const closeBtn = document.getElementById('weather-popup-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', function() {
                popup.style.display = 'none';
                localStorage.setItem('weather-alert-dismissed', new Date().toDateString());
            });
        }
    }, 100);
  }
  
  // Create current weather widget (compact)
  function createWeatherWidget() {
    const widget = document.createElement('div');
    widget.id = 'current-weather-widget';
    widget.className = 'current-weather-widget';
    widget.setAttribute('title', 'Cobb County, GA Weather');
    widget.innerHTML = `
      <div class="weather-widget-content">
        <div class="weather-widget-icon">🌤️</div>
        <div class="weather-widget-info">
          <div class="weather-widget-location">Cobb County, GA</div>
          <div class="weather-widget-temp">--°F</div>
          <div class="weather-widget-condition">Loading</div>
        </div>
      </div>
    `;
    return widget;
  }
  
  // Fetch current weather from NWS
  async function fetchCurrentWeather() {
    try {
      // Step 1: Get grid point from coordinates
      const gridUrl = basePath + 'api/weather-proxy.php?url=' + encodeURIComponent(NWS_CURRENT_URL);
      const gridResponse = await fetch(gridUrl);
      
      if (!gridResponse.ok) {
        throw new Error('Failed to fetch grid point');
      }
      
      const gridText = await gridResponse.text();
      let gridData;
      try {
        gridData = JSON.parse(gridText);
      } catch (e) {
        console.error('Grid data parse error:', e);
        throw new Error('Invalid JSON response');
      }
      
      const forecastUrl = gridData.properties?.forecast || '';
      
      if (!forecastUrl) {
        throw new Error('No forecast URL available');
      }
      
      // Step 2: Get current conditions from forecast
      const forecastProxyUrl = basePath + 'api/weather-proxy.php?url=' + encodeURIComponent(forecastUrl);
      const forecastResponse = await fetch(forecastProxyUrl);
      
      if (!forecastResponse.ok) {
        throw new Error('Failed to fetch forecast');
      }
      
      const forecastText = await forecastResponse.text();
      let forecastData;
      try {
        forecastData = JSON.parse(forecastText);
      } catch (e) {
        console.error('Forecast data parse error:', e);
        throw new Error('Invalid JSON response');
      }
      
      const periods = forecastData.properties?.periods || [];
      
      if (periods.length > 0) {
        const current = periods[0];
        return {
          temperature: current.temperature,
          condition: current.shortForecast || current.detailedForecast || 'Current conditions',
          icon: current.icon || '',
          unit: current.temperatureUnit || 'F'
        };
      }
      
      return null;
    } catch (error) {
      console.error('Error fetching current weather:', error);
      // Return a fallback display instead of null
      return {
        temperature: '--',
        condition: 'Weather unavailable',
        icon: '',
        unit: 'F'
      };
    }
  }
  
  // Display current weather
  function displayCurrentWeather(weather) {
    const widget = document.getElementById('current-weather-widget');
    if (!widget) return;
    
    // Hide widget if weather is unavailable or invalid
    if (!weather || weather.temperature === '--' || weather.condition === 'Weather unavailable' || !weather.temperature) {
      widget.style.display = 'none';
      return;
    }
    
    // Show widget and update content
    widget.style.display = 'flex';
    
    const tempEl = widget.querySelector('.weather-widget-temp');
    const conditionEl = widget.querySelector('.weather-widget-condition');
    const iconEl = widget.querySelector('.weather-widget-icon');
    const locationEl = widget.querySelector('.weather-widget-location');
    
    // Location is always shown
    if (locationEl) {
      locationEl.textContent = 'Cobb County, GA';
    }
    
    if (tempEl && weather) {
      tempEl.textContent = `${weather.temperature}°${weather.unit}`;
    }
    
    if (conditionEl && weather) {
      conditionEl.textContent = weather.condition;
    }
    
    // Update icon based on condition
    if (iconEl && weather) {
      const condition = (weather.condition || '').toLowerCase();
      if (condition.includes('sun') || condition.includes('clear')) {
        iconEl.textContent = '☀️';
      } else if (condition.includes('cloud')) {
        iconEl.textContent = '☁️';
      } else if (condition.includes('rain')) {
        iconEl.textContent = '🌧️';
      } else if (condition.includes('storm') || condition.includes('thunder')) {
        iconEl.textContent = '⛈️';
      } else if (condition.includes('snow')) {
        iconEl.textContent = '❄️';
      } else if (condition.includes('fog') || condition.includes('mist')) {
        iconEl.textContent = '🌫️';
      } else {
        iconEl.textContent = '🌤️';
      }
    }
  }
  
  // Initialize weather alerts
  function initWeatherAlerts() {
    // Create alert banner
    const banner = createWeatherAlertBanner();
    const body = document.body;
    if (body) {
      body.insertAdjacentElement('afterbegin', banner);
    }
    
    // Fetch and display alerts
    fetchWeatherAlerts().then(alerts => {
      displayWeatherAlerts(alerts);
      adjustLayoutForAlerts(); // Always adjust to check if banner is visible
    });
    
    // Refresh alerts every 30 minutes
    setInterval(() => {
      fetchWeatherAlerts().then(alerts => {
        displayWeatherAlerts(alerts);
        adjustLayoutForAlerts(); // Always adjust to check if banner is visible
      });
    }, 30 * 60 * 1000);
  }
  
  // Initialize current weather widget
  function initCurrentWeather() {
    // Create weather widget
    const widget = createWeatherWidget();
    
    // Insert directly into body as floating element
    const body = document.body;
    if (body) {
      body.appendChild(widget);
    }
    
    // Fetch and display current weather
    fetchCurrentWeather().then(weather => {
      displayCurrentWeather(weather);
    });
    
    // Refresh weather every 15 minutes
    setInterval(() => {
      fetchCurrentWeather().then(weather => {
        displayCurrentWeather(weather);
      });
    }, 15 * 60 * 1000);
    
    // Initially hide widget until weather loads
    widget.style.display = 'none';
  }
  
  // Adjust page layout when alerts are displayed
  function adjustLayoutForAlerts() {
    // No layout adjustment needed for popup
  }
  
  // Initialize when DOM is ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
      initWeatherAlerts();
      initCurrentWeather();
    });
  } else {
    initWeatherAlerts();
    initCurrentWeather();
  }
})();
