import { useEffect, useRef, useState } from "react";
import { Link, useNavigate } from "react-router-dom";

import api from "../../services/api";
import { useAuthStore } from "../../store/authStore";

import "./GoogleCallback.css";

function GoogleCallback() {
  const navigate = useNavigate();
  const setAuth = useAuthStore((state) => state.setAuth);

  const [error, setError] = useState("");

  const hasStarted = useRef(false);

  useEffect(() => {
    if (hasStarted.current) return;

    hasStarted.current = true;

    async function completeGoogleLogin() {
      const params = new URLSearchParams(window.location.search);

      const code = params.get("code");
      const googleError = params.get("error");

      // Remove the code from the browser address bar.
      window.history.replaceState(
        {},
        document.title,
        window.location.pathname
      );

      if (googleError) {
        setError("Google sign-in was unsuccessful. Please try again.");
        return;
      }

      if (!code) {
        setError("The Google login code is missing. Please try again.");
        return;
      }

      try {
        const response = await api.post("/auth/google/exchange", {
          code,
        });

        const { customer, token } = response.data;

        if (!customer || !token) {
          throw new Error("The login response was incomplete.");
        }

        // Save the customer session.
        setAuth({
          customer,
          token,
        });

        // Return the customer to the storefront.
        navigate("/", {
          replace: true,
        });
      } catch (err) {
        setError(
          err.response?.data?.message ||
            "Unable to complete Google sign-in. Please try again."
        );
      }
    }

    completeGoogleLogin();
  }, [navigate, setAuth]);

  return (
    <div className="google-callback-page">
      <div className="google-callback-card">
        {!error ? (
          <>
            <div className="google-callback-spinner"></div>

            <h2>Signing you in</h2>

            <p>
              Please wait while we securely complete your Google sign-in.
            </p>
          </>
        ) : (
          <>
            <h2>Sign-in unsuccessful</h2>

            <p className="google-callback-error">{error}</p>

            <Link to="/login" className="google-callback-button">
              Return to Login
            </Link>
          </>
        )}
      </div>
    </div>
  );
}

export default GoogleCallback;
