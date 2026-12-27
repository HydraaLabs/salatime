@extends('mail.layouts.account')
@section('title', $copy['title'])
@section('eyebrow', $copy['eyebrow'])
@section('preheader', $copy['preheader'])
@section('reason', $copy['reason'])
@section('content')
<tr><td style="padding:30px 24px;font-family:Arial,Helvetica,sans-serif;color:#213725;text-align:{{ $direction === 'rtl' ? 'right' : 'left' }};overflow-wrap:anywhere;">
    @php([$beforeName, $afterName] = array_pad(explode(':name', $copy['greeting'], 2), 2, ''))
    <h1 style="margin:0 0 18px;font-size:24px;line-height:32px;color:{{ config('brand.primary', '#2F5233') }};">{{ $beforeName }}@if ($name !== '')<bdi dir="auto">{{ $name }}</bdi>@endif{{ $afterName }}</h1>
    <p style="margin:0 0 24px;font-size:16px;line-height:26px;">{{ $copy['intro'] }}</p>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"><tr><td align="center" style="padding:22px 12px;background-color:{{ config('brand.soft', '#EFF3EA') }};border:1px solid #DFE6D9;border-radius:12px;">
        <p style="margin:0 0 10px;font-size:14px;line-height:22px;color:#364A39;">{{ $copy['code_label'] }}</p>
        <p dir="ltr" style="margin:0;font-family:Consolas,'Courier New',monospace;font-size:32px;line-height:42px;font-weight:700;letter-spacing:4px;color:{{ config('brand.primary', '#2F5233') }};">{{ $code }}</p>
    </td></tr></table>
    <p style="margin:24px 0 12px;font-size:15px;line-height:25px;">{{ $copy['expiry'] }}</p>
    <p style="margin:0 0 24px;font-size:15px;line-height:25px;color:#364A39;">{{ $copy['ignore'] }}</p>
    <p style="margin:0;font-size:15px;line-height:25px;">{{ $copy['farewell'] }}<br><strong style="color:{{ config('brand.primary', '#2F5233') }};">{{ $copy['team'] }}</strong></p>
</td></tr>
@endsection
