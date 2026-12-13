#!/usr/bin/env python3
"""
VTBTS GPS Simulator
Sends dummy GPS points to the /gps endpoint for demo device 00848AE9.
Pick a town, click Push. Optional auto-push every N seconds.

Run:
    python3 gps_simulator.py
"""
import json
import random
import time
import urllib.request
import urllib.error
import tkinter as tk
from tkinter import ttk

DEVICE_ID = "00848AE9"
API_KEY   = "devkey-848AE9"

SERVERS = [
    "http://localhost:8000/gps",
    "http://127.0.0.1:8000/gps",
    "http://localhost:3011/gps",
    "http://13.140.160.138:3011/gps",
]

# Sri Lankan town centres (lat, lon)
TOWNS = {
    "Colombo":      (6.9271, 79.8612),
    "Gampaha":      (7.0917, 79.9997),
    "Kandy":        (7.2906, 80.6337),
    "Galle":        (6.0329, 80.2168),
    "Jaffna":       (9.6615, 80.0255),
    "Negombo":      (7.2083, 79.8358),
    "Matara":       (5.9485, 80.5353),
    "Kurunegala":   (7.4863, 80.3647),
    "Anuradhapura": (8.3114, 80.4037),
    "Ratnapura":    (6.6828, 80.4036),
    "Nuwara Eliya": (6.9497, 80.7891),
    "Batticaloa":   (7.7170, 81.7000),
    "Trincomalee":  (8.5874, 81.2152),
    "Moratuwa":     (6.7730, 79.8816),
}


class GpsSim(tk.Tk):
    def __init__(self):
        super().__init__()

        # ----- unified palette (Tailwind-inspired) -----
        BG         = "#F9FAFB"   # window - gray-50
        CARD       = "#FFFFFF"   # elevated surface
        BORDER     = "#E5E7EB"   # gray-200
        TEXT       = "#111827"   # gray-900
        SUBTLE     = "#374151"   # gray-700 - strong label
        MUTED      = "#6B7280"   # gray-500 - caption
        INPUT_BG   = "#FFFFFF"

        PRIMARY    = "#4F46E5"   # indigo-600
        PRIMARY_H  = "#4338CA"   # indigo-700 hover
        SUCCESS    = "#059669"   # emerald-600
        SUCCESS_H  = "#047857"
        DANGER     = "#DC2626"   # red-600
        DANGER_H   = "#B91C1C"
        NEUTRAL    = "#6B7280"   # gray-500
        NEUTRAL_H  = "#4B5563"

        LOG_OK     = "#059669"   # green log line
        LOG_ERR    = "#DC2626"   # red log line
        LOG_INFO   = "#4B5563"

        self.title("VTBTS GPS Simulator")
        self.geometry("540x540")
        self.resizable(False, False)
        self.configure(bg=BG)

        self._auto_job = None
        self._danger = DANGER;  self._danger_h  = DANGER_H
        self._success = SUCCESS; self._success_h = SUCCESS_H

        # ----- header -----
        hdr = tk.Frame(self, bg=BG); hdr.pack(fill="x", padx=22, pady=(20, 6))
        tk.Label(hdr, text="VTBTS GPS Simulator",
                 font=("Helvetica", 17, "bold"), bg=BG, fg=TEXT).pack(anchor="w")
        tk.Label(hdr, text=f"Device {DEVICE_ID}  ·  key {API_KEY}",
                 bg=BG, fg=MUTED, font=("Helvetica", 10)).pack(anchor="w", pady=(2, 0))

        # ----- form card -----
        card = tk.Frame(self, bg=CARD, highlightbackground=BORDER, highlightthickness=1)
        card.pack(fill="x", padx=22, pady=12)
        form = tk.Frame(card, bg=CARD); form.pack(padx=18, pady=16, fill="x")

        def label(text, r):
            tk.Label(form, text=text, bg=CARD, fg=SUBTLE,
                     font=("Helvetica", 10, "bold")).grid(row=r, column=0, sticky="w", pady=7)

        def spin(r, from_, to_, var):
            tk.Spinbox(form, from_=from_, to=to_, textvariable=var, width=8,
                       bg=INPUT_BG, fg=TEXT, relief="flat",
                       highlightthickness=1, highlightbackground=BORDER,
                       highlightcolor=PRIMARY,
                       buttonbackground=BG).grid(row=r, column=1, sticky="w", padx=(14, 0))

        label("Server URL", 0)
        self.server_var = tk.StringVar(value=SERVERS[0])
        ttk.Combobox(form, textvariable=self.server_var, values=SERVERS,
                     width=38).grid(row=0, column=1, sticky="w", padx=(14, 0))

        label("Town", 1)
        self.town_var = tk.StringVar(value="Colombo")
        ttk.Combobox(form, textvariable=self.town_var, values=list(TOWNS.keys()),
                     state="readonly", width=38).grid(row=1, column=1, sticky="w", padx=(14, 0))

        label("Speed (km/h)", 2); self.spd_var = tk.IntVar(value=40)
        spin(2, 0, 120, self.spd_var)

        label("Direction (°)", 3); self.dir_var = tk.IntVar(value=90)
        spin(3, 0, 359, self.dir_var)

        label("Auto every (s)", 4); self.interval_var = tk.IntVar(value=5)
        spin(4, 1, 60, self.interval_var)

        # ----- buttons -----
        btns = tk.Frame(self, bg=BG); btns.pack(pady=(6, 10))
        def pill(parent, text, cmd, base, hover, fg="#FFFFFF"):
            b = tk.Label(parent, text=text, bg=base, fg=fg,
                         font=("Helvetica", 11, "bold"),
                         padx=22, pady=10, cursor="hand2")
            b._base, b._hover = base, hover
            b.bind("<Button-1>", lambda e: cmd())
            b.bind("<Enter>",    lambda e: e.widget.configure(bg=e.widget._hover))
            b.bind("<Leave>",    lambda e: e.widget.configure(bg=e.widget._base))
            return b
        pill(btns, "Push once",  self.push_once,  PRIMARY, PRIMARY_H).pack(side="left", padx=5)
        self.auto_btn = pill(btns, "Start auto", self.toggle_auto, SUCCESS, SUCCESS_H)
        self.auto_btn.pack(side="left", padx=5)
        pill(btns, "Clear log",  self.clear_log, NEUTRAL, NEUTRAL_H).pack(side="left", padx=5)

        # ----- activity log -----
        tk.Label(self, text="ACTIVITY", bg=BG, fg=MUTED,
                 font=("Helvetica", 9, "bold")).pack(anchor="w", padx=24, pady=(4, 4))
        log_wrap = tk.Frame(self, bg=BORDER); log_wrap.pack(padx=22, pady=(0, 18), fill="x")
        self.status = tk.Text(log_wrap, height=10, width=60, state="disabled",
                              bg=CARD, fg=TEXT, font=("Menlo", 10),
                              relief="flat", padx=12, pady=10, bd=0,
                              selectbackground=PRIMARY, selectforeground="white")
        self.status.pack(padx=1, pady=1, fill="x")
        # colour tags
        self.status.tag_configure("ok",   foreground=LOG_OK)
        self.status.tag_configure("err",  foreground=LOG_ERR)
        self.status.tag_configure("info", foreground=LOG_INFO)

    def log(self, msg, kind="info"):
        self.status.configure(state="normal")
        self.status.insert("end", msg + "\n", kind)
        self.status.see("end")
        self.status.configure(state="disabled")

    def clear_log(self):
        self.status.configure(state="normal")
        self.status.delete("1.0", "end")
        self.status.configure(state="disabled")

    def push_once(self):
        town = self.town_var.get()
        lat, lon = TOWNS[town]
        lat += random.uniform(-0.003, 0.003)
        lon += random.uniform(-0.003, 0.003)
        ts = int(time.time())
        payload = {
            "id": DEVICE_ID,
            "ts": ts,
            "data": [{
                "ts": ts,
                "la": round(lat, 6),
                "lo": round(lon, 6),
                "spd": int(self.spd_var.get()),
                "dir": int(self.dir_var.get()),
            }],
        }
        url = self.server_var.get().strip()
        body = json.dumps(payload).encode()
        req = urllib.request.Request(
            url, data=body, method="POST",
            headers={"Content-Type": "application/json", "X-API-Key": API_KEY},
        )
        try:
            with urllib.request.urlopen(req, timeout=6) as r:
                self.log(f"[{town:<12}] {r.status}  {r.read().decode().strip()[:90]}", "ok")
        except urllib.error.HTTPError as e:
            self.log(f"[{town:<12}] {e.code}  {e.read().decode().strip()[:90]}", "err")
        except Exception as e:
            self.log(f"[{town:<12}] ERROR  {e}", "err")

    def toggle_auto(self):
        if self._auto_job is None:
            self.auto_btn.configure(text="Stop auto", bg=self._danger)
            self.auto_btn._base, self.auto_btn._hover = self._danger, self._danger_h
            self._tick()
        else:
            self.after_cancel(self._auto_job)
            self._auto_job = None
            self.auto_btn.configure(text="Start auto", bg=self._success)
            self.auto_btn._base, self.auto_btn._hover = self._success, self._success_h
            self.log("auto push stopped", "info")

    def _tick(self):
        self.push_once()
        self._auto_job = self.after(int(self.interval_var.get()) * 1000, self._tick)


if __name__ == "__main__":
    GpsSim().mainloop()
