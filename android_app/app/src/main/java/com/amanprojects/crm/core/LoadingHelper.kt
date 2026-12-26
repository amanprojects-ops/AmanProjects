package com.amanprojects.crm.core

import android.view.View
import android.widget.TextView
import com.amanprojects.crm.R

/**
 * Reusable smooth fade-in / fade-out page loader overlay helper.
 */
object LoadingHelper {
    fun show(overlay: View?, message: String = "Loading...") {
        if (overlay == null) return
        overlay.findViewById<TextView>(R.id.tvLoadingMessage)?.text = message
        overlay.animate().cancel()
        if (overlay.visibility != View.VISIBLE) {
            overlay.alpha = 0f
            overlay.visibility = View.VISIBLE
            overlay.animate().alpha(1f).setDuration(140).start()
        } else {
            overlay.alpha = 1f
        }
    }

    fun hide(overlay: View?) {
        if (overlay == null || overlay.visibility != View.VISIBLE) return
        overlay.animate().cancel()
        overlay.animate()
            .alpha(0f)
            .setDuration(160)
            .withEndAction {
                overlay.visibility = View.GONE
                overlay.alpha = 1f
            }
            .start()
    }
}
