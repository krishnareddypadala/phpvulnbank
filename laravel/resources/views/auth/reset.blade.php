@extends('layouts.app')

@section('content')
    <h2>Choose a new password</h2>

    {{--
        The token arrives in the query string (/reset?token=...). On a poisoned
        link the victim's browser sends it to the ATTACKER's host, which is the
        whole VULN-93 chain; this page is the legitimate destination the link
        was supposed to point at. The token is read from the URL below.
    --}}
    <form onsubmit="doReset(event)">
        <label>new password</label>
        <input type="password" id="pwd" name="pwd">
        <button type="submit">reset password</button>
    </form>
@endsection

@section('scripts')
<script>
function tokenFromUrl() {
    return new URLSearchParams(window.location.search).get('token') || '';
}

async function doReset(e) {
    e.preventDefault();
    const r = await api('POST', '/api/v2/password/reset', {
        token: tokenFromUrl(),
        pwd: document.getElementById('pwd').value,
    }, true);

    renderText(r.json ? r.json.message : r.text);
}
</script>
@endsection
