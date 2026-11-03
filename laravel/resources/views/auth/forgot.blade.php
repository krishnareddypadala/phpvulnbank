@extends('layouts.app')

@section('content')
    <h2>Forgot your password?</h2>

    <p>Enter your username and we will email you a link to reset your password.</p>

    <form onsubmit="doForgot(event)">
        <label>username</label>
        <input type="text" id="uname" name="uname">
        <button type="submit">email me a reset link</button>
    </form>
@endsection

@section('scripts')
<script>
async function doForgot(e) {
    e.preventDefault();
    const r = await api('POST', '/api/v2/password/forgot', {
        uname: document.getElementById('uname').value,
    }, true);

    // The message is generic by design (no user enumeration, and the token is
    // never returned in the body). The reset link is in the mail log.
    renderText(r.json ? r.json.message : r.text);
}
</script>
@endsection
