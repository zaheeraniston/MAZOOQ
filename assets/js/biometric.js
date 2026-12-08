function b64urlToBuf(b64url) {
  const pad = '='.repeat((4 - (b64url.length % 4)) % 4);
  const b64 = (b64url + pad).replace(/-/g, '+').replace(/_/g, '/');
  const raw = atob(b64);
  const arr = new Uint8Array(raw.length);
  for (let i = 0; i < raw.length; i++) arr[i] = raw.charCodeAt(i);
  return arr.buffer;
}

function bufToB64url(buf) {
  const bytes = new Uint8Array(buf);
  let bin = '';
  for (let i = 0; i < bytes.byteLength; i++) bin += String.fromCharCode(bytes[i]);
  return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
}

async function registerPartnerBiometric(baseUrl, partnerName) {
  if (!window.PublicKeyCredential) {
    alert('Biometric WebAuthn is not supported in this browser or requires HTTPS / localhost.');
    return;
  }
  try {
    const chRes = await fetch(baseUrl + '/partner/api_biometric.php?action=reg_challenge');
    const ch = await chRes.json();
    if (!ch.ok) { alert(ch.error || 'Could not start biometric setup'); return; }

    const cred = await navigator.credentials.create({
      publicKey: {
        challenge: b64urlToBuf(ch.challenge),
        rp: ch.rp,
        user: { id: b64urlToBuf(ch.user.id), name: ch.user.name, displayName: ch.user.displayName },
        pubKeyCredParams: [{ alg: -7, type: 'public-key' }, { alg: -257, type: 'public-key' }],
        authenticatorSelection: { authenticatorAttachment: 'platform', userVerification: 'required' },
        timeout: 60000
      }
    });

    const credId = bufToB64url(cred.rawId);
    const clientDataJSON = bufToB64url(cred.response.clientDataJSON);
    const saveRes = await fetch(baseUrl + '/partner/api_biometric.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'register',
        credential_id: credId,
        client_data_json: clientDataJSON,
        device_label: navigator.platform || 'Biometric Device'
      })
    });
    const saved = await saveRes.json();
    if (saved.ok) {
      localStorage.setItem('mz_partner_bio_cred', credId);
      localStorage.setItem('mz_partner_bio_name', partnerName);
      location.reload();
    } else {
      alert(saved.error || 'Could not save biometric');
    }
  } catch (e) {
    alert('Biometric setup cancelled or unavailable: ' + e.message);
  }
}

async function disablePartnerBiometric(baseUrl) {
  await fetch(baseUrl + '/partner/api_biometric.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'disable' })
  });
  localStorage.removeItem('mz_partner_bio_cred');
  localStorage.removeItem('mz_partner_bio_name');
  location.reload();
}

async function loginPartnerWithBiometric(baseUrl) {
  const credId = localStorage.getItem('mz_partner_bio_cred');
  if (!credId) {
    alert('No biometric profile linked on this device. Please login with mobile & password first and enable Biometric in Profile.');
    return;
  }
  try {
    const chRes = await fetch(baseUrl + '/partner/api_biometric.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'login_challenge', credential_id: credId })
    });
    const ch = await chRes.json();
    if (!ch.ok) { alert(ch.error || 'Biometric login unavailable'); return; }

    const assertion = await navigator.credentials.get({
      publicKey: {
        challenge: b64urlToBuf(ch.challenge),
        rpId: ch.rpId,
        allowCredentials: [{ id: b64urlToBuf(credId), type: 'public-key' }],
        userVerification: 'required',
        timeout: 60000
      }
    });

    const verRes = await fetch(baseUrl + '/partner/api_biometric.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'verify_login',
        credential_id: bufToB64url(assertion.rawId),
        client_data_json: bufToB64url(assertion.response.clientDataJSON)
      })
    });
    const ver = await verRes.json();
    if (ver.ok) {
      window.location.href = ver.redirect;
    } else {
      alert(ver.error || 'Biometric login failed');
    }
  } catch (e) {
    alert('Biometric verification cancelled or failed.');
  }
}
