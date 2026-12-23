{if !empty($address.domestic_country)}
    <div class="alert alert-warning dhldp-domestic-address-warning" role="status"
         data-products="{$address.domestic_products|escape:'html':'UTF-8'}"
         data-house-number="{$address.house_number_pattern|escape:'html':'UTF-8'}"
         {if !$address.review_domestic_address}style="display:none"{/if}>
        {$address.domestic_address_warning|escape:'html':'UTF-8'}
    </div>
{/if}
