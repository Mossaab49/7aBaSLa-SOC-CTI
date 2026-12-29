#!/usr/bin/env python3
"""Faux MISP minimal (labo de test). Implemente seulement les routes REST que
custom-misp-push.py utilise. Etat en memoire. NE PAS utiliser en prod."""
import json
import sys
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

EVENTS = {}       # id -> {"info":..., "Attribute":[...]}
NEXT_ID = [0]


def all_attribute_values():
    vals = {}
    for eid, ev in EVENTS.items():
        for a in ev["Attribute"]:
            vals.setdefault(a["value"], []).append({**a, "event_id": eid})
    return vals


class H(BaseHTTPRequestHandler):
    def log_message(self, *a):
        pass

    def _body(self):
        n = int(self.headers.get("Content-Length", 0))
        raw = self.rfile.read(n) if n else b"{}"
        try:
            return json.loads(raw or b"{}")
        except ValueError:
            return {}

    def _send(self, obj, code=200):
        data = json.dumps(obj).encode()
        self.send_response(code)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(data)))
        self.end_headers()
        self.wfile.write(data)

    def do_GET(self):
        if self.path == "/debug/dump":
            self._send(EVENTS)
        else:
            self._send({"error": "not found"}, 404)

    def do_POST(self):
        body = self._body()
        p = self.path.rstrip("/")

        if p == "/attributes/restSearch":
            value = body.get("value")
            hits = all_attribute_values().get(value, [])
            self._send({"response": {"Attribute": hits}})

        elif p == "/events/restSearch":
            info = body.get("eventinfo")
            out = [{"Event": {"id": eid, "info": ev["info"]}}
                   for eid, ev in EVENTS.items() if info and info in ev["info"]]
            self._send({"response": out})

        elif p == "/events/add":
            NEXT_ID[0] += 1
            eid = str(NEXT_ID[0])
            EVENTS[eid] = {"info": body.get("Event", {}).get("info", ""), "Attribute": []}
            self._send({"Event": {"id": eid, "info": EVENTS[eid]["info"]}})

        elif p.startswith("/attributes/add/"):
            eid = p.rsplit("/", 1)[1]
            if eid not in EVENTS:
                self._send({"error": "event not found"}, 404)
                return
            attr = {"type": body.get("type"), "category": body.get("category"),
                    "value": body.get("value"), "comment": body.get("comment", "")}
            EVENTS[eid]["Attribute"].append(attr)
            self._send({"Attribute": attr})

        elif p.startswith("/events/publish/"):
            self._send({"saved": True, "success": True, "message": "Job queued"})

        else:
            self._send({"error": "not found: " + p}, 404)


if __name__ == "__main__":
    port = int(sys.argv[1]) if len(sys.argv) > 1 else 8899
    ThreadingHTTPServer(("127.0.0.1", port), H).serve_forever()
