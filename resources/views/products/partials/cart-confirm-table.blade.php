<table class="confirm-table TableAllL cart-confirm-table{{ !empty($amounts) ? ' cart-confirm-amounts' : '' }}">
    <tbody>
        @foreach ($rows as $row)
            <tr>
                <th scope="row" class="confirm-label TableLeft">{{ $row['label'] }}</th>
                <td @class(['confirm-value TableRight', 'cart-confirm-emphasis' => !empty($row['emphasis'])])>{{ $row['value'] }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
