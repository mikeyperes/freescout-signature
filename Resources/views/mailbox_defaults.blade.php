@extends('layouts.app')

@section('title', 'Signature Defaults per Mailbox')

@section('content')
<div class="container" style="max-width:800px;padding:20px;">

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;">
        <h2 style="margin:0;font-size:22px;color:#333;">
            <i class="glyphicon glyphicon-inbox" style="margin-right:8px;color:#8e59c3;"></i>
            Signature Defaults
            <small style="font-size:13px;color:#999;margin-left:8px;">Per mailbox</small>
        </h2>
        <a href="{{ url('/hexaweb/signature/my') }}" class="btn btn-default btn-sm">
            <i class="glyphicon glyphicon-pencil"></i> My Signatures
        </a>
    </div>

    @if(session('flash_success_floating'))
        <div class="alert alert-success">{{ session('flash_success_floating') }}</div>
    @endif

    <div class="alert alert-info" style="font-size:13px;">
        <i class="glyphicon glyphicon-info-sign"></i>
        Set which signature is inserted by default when replying in each mailbox.
        Users can still override this with their own default, or switch signatures in the reply form.
        Setting <strong>None</strong> means no signature is auto-inserted for that mailbox.
    </div>

    @if($mailboxes->isEmpty())
        <div class="alert alert-warning">No mailboxes found.</div>
    @else
    <form method="POST" action="{{ url('/hexaweb/signature/mailbox-defaults/save') }}">
        {{ csrf_field() }}
        <div class="panel panel-default">
            <div class="panel-heading"><strong>Mailbox → Default Signature</strong></div>
            <table class="table table-condensed" style="margin:0;font-size:13px;">
                <thead style="background:#f5f5f5;">
                    <tr>
                        <th style="padding:10px 16px;">Mailbox</th>
                        <th style="padding:10px 16px;">Default Signature</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($mailboxes as $mb)
                    <tr>
                        <td style="padding:10px 16px;vertical-align:middle;">
                            <strong>{{ $mb->name }}</strong>
                            <br><small style="color:#aaa;">{{ $mb->email }}</small>
                        </td>
                        <td style="padding:10px 16px;vertical-align:middle;">
                            <select name="defaults[{{ $mb->id }}]" class="form-control input-sm" style="max-width:300px;">
                                <option value="">— None (no auto-signature) —</option>
                                @foreach($users as $u)
                                    @if(!empty($userSigs[$u->id]))
                                        <optgroup label="{{ $u->first_name }} {{ $u->last_name }}">
                                            @foreach($userSigs[$u->id] as $sig)
                                                <option value="{{ $sig->id }}"
                                                    {{ isset($defaults[$mb->id]) && $defaults[$mb->id] == $sig->id ? 'selected' : '' }}>
                                                    {{ $sig->name }}
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                @endforeach
                            </select>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <button type="submit" class="btn btn-primary">
            <i class="glyphicon glyphicon-floppy-disk"></i> Save Defaults
        </button>
    </form>
    @endif

</div>
@endsection
