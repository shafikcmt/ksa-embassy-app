// VisaDeskPro — runs one Manpower lookup in a background tab of the agent's own browser.
// VisaDeskPro page → here → the official page. The finished page is printed to PDF by Chrome itself.
const MP_URLS = {
  evisa: 'https://visa.mofa.gov.sa/Home/Index',
  enjaz: 'https://visa.mofa.gov.sa/Enjaz/GetVisaInformation/Visa',
  applicant: 'https://visa.mofa.gov.sa/VisaPerson/GetApplicantData',   // only the photo and date are read
};
const mpSleep = (ms) => new Promise((r) => setTimeout(r, ms));
// Kept in session storage: Chrome may stop this worker while the agent is typing the code.
const mpJob = async () => (await chrome.storage.session.get('mpJob')).mpJob || null;

async function mpClose() {
  const job = await mpJob();
  await chrome.storage.session.remove('mpJob');
  if (job) await chrome.tabs.remove(job.tabId).catch(() => {});
}

async function mpAsk(job, cmd, extra) {
  try { return (await chrome.tabs.sendMessage(job.tabId, { type: 'mp', cmd, kind: job.kind, values: job.values, ...extra })) || { step: 'pending' }; }
  catch (e) { return { step: 'pending' }; }   // the page is still loading
}

// The site asked for something we could not do for the agent: show the page and wait for the result.
async function mpManual(job) {
  await chrome.tabs.update(job.tabId, { active: true }).catch(() => {});
  return { step: 'manual', message: 'Finish this search on the official page that just opened (check the numbers, type the code, press Search).' };
}

async function mpPrint(job) {
  const marked = await mpAsk(job, 'highlight');
  const target = { tabId: job.tabId };
  await chrome.debugger.attach(target, '1.3');
  try {
    const r = await chrome.debugger.sendCommand(target, 'Page.printToPDF', { printBackground: true, paperWidth: 8.27, paperHeight: 11.69, marginTop: 0.3, marginBottom: 0.3, marginLeft: 0.3, marginRight: 0.3 });
    return { pdf: r.data, issued: marked.issued !== false, photo: marked.photo, application_date: marked.application_date };
  } finally { await chrome.debugger.detach(target).catch(() => {}); }
}

async function mpWait(job, seconds) {
  let length = -1;
  for (let i = 0; i < seconds; i++) {
    await mpSleep(1000);
    if (!(await chrome.tabs.get(job.tabId).catch(() => null))) return { step: 'error', message: 'The official page was closed. Press Visa Enjaz again.' };
    const r = await mpAsk(job, 'read');
    if (r.step === 'captcha') return r;
    if (r.step === 'result') {
      if (r.length === length) {   // the same twice in a row: the lists under the visa have arrived
        const made = job.kind === 'applicant' ? await mpAsk(job, 'applicant') : await mpPrint(job);
        await mpClose();
        return { ...made, step: 'done' };
      }
      length = r.length;
      await mpSleep(2000);
    }
  }
  return null;
}

async function mpRun(msg) {
  if (msg.action === 'cancel') { await mpClose(); return { step: 'cancelled' }; }

  if (msg.action === 'start') {
    if (!MP_URLS[msg.kind]) return { step: 'error', message: 'Unknown lookup.' };
    await mpClose();
    const tab = await chrome.tabs.create({ url: MP_URLS[msg.kind], active: false });
    const job = { tabId: tab.id, kind: msg.kind, values: msg.values };
    await chrome.storage.session.set({ mpJob: job });
    for (let i = 0; i < 25; i++) {
      await mpSleep(1000);
      const r = await mpAsk(job, 'prepare');
      if (r.step === 'captcha') return r;
    }
    return mpManual(job);
  }

  const job = await mpJob();
  if (!job) return { step: 'error', message: 'This search expired. Press Visa Enjaz again.' };

  if (msg.action === 'code') {
    const r = await mpAsk(job, 'submit', { code: String(msg.code || '').trim() });
    if (r.step !== 'submitted') return mpManual(job);
    return (await mpWait(job, 40)) || mpManual(job);
  }
  return (await mpWait(job, 50)) || { step: 'manual', message: 'Still waiting for the result on the official page…' };
}
