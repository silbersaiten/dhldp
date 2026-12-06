{capture assign=dhldp_pref_error}{l s='Your delivery preferences could not be saved. Reload the delivery step and try again.' mod='dhldp'}{/capture}
{capture assign=dhldp_pref_saved}{l s='Delivery preferences saved.' mod='dhldp'}{/capture}
{foreach $dhldp_offers as $carrier => $offer}
<fieldset class="dhldp-delivery-preferences form-group" hidden
          data-address="{$dhldp_address|intval}" data-carrier="{$carrier|intval}" data-offer="{$offer.token|escape:'html':'UTF-8'}"
          data-url="{$dhldp_save_url|escape:'html':'UTF-8'}" data-stale="{if $offer.stale}1{else}0{/if}"
          data-error="{$dhldp_pref_error|escape:'html':'UTF-8'}" data-saved="{$dhldp_pref_saved|escape:'html':'UTF-8'}">
    <legend>{l s='DHL delivery preferences' mod='dhldp'}</legend>
    {if in_array('PreferredLocation', $offer.services) || in_array('PreferredNeighbour', $offer.services)}
        <div class="form-group">
            <label for="dhldp-method-{$carrier|intval}">{l s='If I am not at home' mod='dhldp'}</label>
            <select class="form-control" id="dhldp-method-{$carrier|intval}" data-method>
                <option value="">{l s='No preference' mod='dhldp'}</option>
                {if in_array('PreferredLocation', $offer.services)}
                    <option value="PreferredLocation"{if $offer.method == 'PreferredLocation'} selected{/if}>{l s='Leave at my chosen location' mod='dhldp'}</option>
                {/if}
                {if in_array('PreferredNeighbour', $offer.services)}
                    <option value="PreferredNeighbour"{if $offer.method == 'PreferredNeighbour'} selected{/if}>{l s='Deliver to my neighbour' mod='dhldp'}</option>
                {/if}
            </select>
        </div>
        <div class="form-group" data-instructions hidden>
            <label for="dhldp-details-{$carrier|intval}">
                <span data-location>{l s='Describe a secure, accessible drop-off location on your property' mod='dhldp'}</span>
                <span data-neighbour>{l s='Enter the name and address of your neighbour' mod='dhldp'}</span>
            </label>
            <input class="form-control" id="dhldp-details-{$carrier|intval}" type="text" maxlength="100" data-details value="{$offer.details|escape:'html':'UTF-8'}">
        </div>
    {/if}
    {if in_array('PreferredDay', $offer.services)}
        {if $offer.days}
            <div class="form-group">
                <label for="dhldp-day-{$carrier|intval}">{l s='Preferred delivery day' mod='dhldp'}</label>
                <select class="form-control" id="dhldp-day-{$carrier|intval}" data-day>
                    <option value="">{l s='Next available delivery' mod='dhldp'}</option>
                    {foreach $offer.days as $day}
                        <option value="{$day|escape:'html':'UTF-8'}"{if $day == $offer.day} selected{/if}>{$day|escape:'html':'UTF-8'}</option>
                    {/foreach}
                </select>
            </div>
        {else}
            <p>{l s='DHL currently offers no delivery day for this address.' mod='dhldp'}</p>
        {/if}
    {/if}
    {if $offer.stale}<p>{l s='A previous preference is no longer available. Please review your selection.' mod='dhldp'}</p>{/if}
    {if $offer.days || $offer.stale || in_array('PreferredLocation', $offer.services) || in_array('PreferredNeighbour', $offer.services)}
        <button type="button" class="btn btn-secondary" data-apply>{l s='Save delivery preferences' mod='dhldp'}</button>
    {/if}
    <span role="status" aria-live="polite" data-status></span>
</fieldset>
{/foreach}

