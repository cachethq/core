<x-cachet::dashboard.form :definition="$page->forms['payload']" />
<form method="POST" action="{{ $actions['save'] }}">
    @csrf
</form>
