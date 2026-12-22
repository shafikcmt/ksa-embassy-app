# Demo video source (1920x1080, 208 s)

Screens and PDFs are captured from a throwaway local copy of the app with dummy data only.
Run outside the repo: seed_demo.php (in the app copy) -> cap1.js, cap2.js, cap3.js ->
align.py (pause-aligns the script to the voiceover, writes timing.json) -> data.js
(meta.json + timing.json) -> render.js. Paths in these scripts are from the original session
and need adjusting. The MP3, screenshots and MP4 are not committed.

Sentence 33 of the voiceover (128.95-133.75 s) is muted: payment vouchers are money OUT and
the form has no invoice auto-fill, so that sentence was wrong.
