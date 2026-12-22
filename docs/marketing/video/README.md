# Demo video source (1920x1080, 208 s)

Screens and PDFs are captured from a throwaway local copy of the app with dummy data only.
Run outside the repo: seed_demo.php (in the app copy) -> cap1.js, cap2.js, cap3.js ->
align.py (pause-aligns the script to the voiceover, writes timing.json) -> data.js
(meta.json + timing.json) -> render.js. Paths in these scripts are from the original session
and need adjusting. The MP3, screenshots and MP4 are not committed.

Sentence 33 of the first voiceover was wrong (payment vouchers are money OUT, no invoice
auto-fill). The owner recorded a replacement; seconds 3.12-8.06 of that second file were
spliced in at 128.85 s, with the first file muted 128.65-133.85 s.
