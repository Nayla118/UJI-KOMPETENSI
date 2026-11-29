package com.naylaaisyah.traveloapp.ui.screens.booking

import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Add
import androidx.compose.material.icons.filled.Remove
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import com.naylaaisyah.traveloapp.ui.theme.PlumInk
import com.naylaaisyah.traveloapp.ui.theme.PlumMuted
import com.naylaaisyah.traveloapp.ui.theme.Rosewood
import com.naylaaisyah.traveloapp.ui.theme.TraveloSpacing

/**
 * One row of the party split (adults / children / infants). The stepper never
 * drops below [minimum] and is disabled when the package capacity is reached.
 */
@Composable
fun PartyCounter(
    label: String,
    helper: String,
    value: Int,
    minimum: Int,
    canIncrease: Boolean,
    onDecrease: () -> Unit,
    onIncrease: () -> Unit
) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .padding(vertical = TraveloSpacing.xxs),
        verticalAlignment = Alignment.CenterVertically
    ) {
        Column(modifier = Modifier.weight(1f)) {
            Text(
                text = label,
                style = MaterialTheme.typography.bodyMedium,
                color = PlumInk
            )
            Text(
                text = helper,
                style = MaterialTheme.typography.bodySmall,
                color = PlumMuted
            )
        }
        IconButton(
            onClick = onDecrease,
            enabled = value > minimum
        ) {
            Icon(
                imageVector = Icons.Default.Remove,
                contentDescription = "Remove one $label",
                tint = if (value > minimum) Rosewood else PlumMuted.copy(alpha = 0.4f)
            )
        }
        Text(
            text = "$value",
            style = MaterialTheme.typography.titleMedium,
            color = PlumInk,
            textAlign = TextAlign.Center,
            modifier = Modifier.width(32.dp)
        )
        IconButton(
            onClick = onIncrease,
            enabled = canIncrease
        ) {
            Icon(
                imageVector = Icons.Default.Add,
                contentDescription = "Add one $label",
                tint = if (canIncrease) Rosewood else PlumMuted.copy(alpha = 0.4f)
            )
        }
    }
}
