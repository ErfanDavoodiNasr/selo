import json, glob, os
d=json.load(open("docs/perf/lighthouse/baseline-mobile-login-run1"))
audits=d["audits"]
print("CONSOLE", json.dumps(audits.get("errors-in-console",{}).get("details",{}).get("items",[]), ensure_ascii=False)[:2500])
print("RENDER_BLOCKING", audits.get("render-blocking-resources",{}).get("details",{}).get("items",[]))
print("TOTAL_BYTE", audits.get("total-byte-weight",{}).get("details",{}).get("items",[])[:10])
print("UNUSED_JS", audits.get("unused-javascript",{}).get("details",{}).get("items",[])[:5])
print("CACHE", audits.get("uses-long-cache-ttl",{}).get("displayValue"), audits.get("uses-long-cache-ttl",{}).get("score"))
print("HTTP2", audits.get("uses-http2",{}).get("score"), audits.get("uses-http2",{}).get("title"))
print("LCP_EL", audits.get("largest-contentful-paint-element",{}).get("details",{}).get("items",[])[:2])
