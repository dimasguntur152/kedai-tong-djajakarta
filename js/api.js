const TOKEN_STORAGE_KEY = "kedai_auth_token";

window.MenuApi = Object.freeze({
  apiRoot: "https://testing-hidden-snake.abasthan.app/api",
  baseUrl: "https://testing-hidden-snake.abasthan.app/api/menus",

  getToken() {
    return window.localStorage.getItem(TOKEN_STORAGE_KEY) || "";
  },

  setToken(token) {
    if (token) {
      window.localStorage.setItem(TOKEN_STORAGE_KEY, token);
    } else {
      window.localStorage.removeItem(TOKEN_STORAGE_KEY);
    }
  },

  clearToken() {
    window.localStorage.removeItem(TOKEN_STORAGE_KEY);
  },

  async request(url, options = {}) {
    const token = this.getToken();
    const headers = {
      Accept: "application/json",
      ...options.headers,
    };

    if (token && !headers.Authorization) {
      headers.Authorization = `Bearer ${token}`;
    }

    const response = await fetch(url, {
      ...options,
      headers,
    });

    let payload;

    try {
      payload = await response.json();
    } catch {
      throw new Error("Respons dari Laravel bukan JSON yang valid.");
    }

    if (response.status === 401) {
      this.clearToken();
      window.dispatchEvent(new CustomEvent("auth:unauthorized"));
    }

    if (!response.ok) {
      const errors = payload.errors
        ? Object.values(payload.errors).flat().join("\n")
        : "";

      throw new Error(
        errors || payload.message || `Terjadi kesalahan (${response.status}).`,
      );
    }

    return payload;
  },

  async login(email, password) {
    const payload = await this.request(`${this.apiRoot}/login`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify({ email, password }),
    });

    if (payload?.data?.token) {
      this.setToken(payload.data.token);
    }

    return payload.data;
  },

  async me() {
    const payload = await this.request(`${this.apiRoot}/me`);
    return payload.data;
  },

  async logout() {
    try {
      if (this.getToken()) {
        await this.request(`${this.apiRoot}/logout`, {
          method: "POST",
        });
      }
    } finally {
      this.clearToken();
    }
  },

  async getMenus() {
    const payload = await this.request(this.baseUrl);

    if (!Array.isArray(payload.data)) {
      throw new Error("Format data menu dari Laravel tidak valid.");
    }

    return payload.data.map((product) => ({
      ...product,
      category_id: product.category_id,
      category: product.category?.name || "",
      image: product.image
        ? product.image.startsWith("http")
          ? product.image
          : `https://testing-hidden-snake.abasthan.app/storage/${product.image}`
        : "",
    }));
  },

  async createMenu(formData) {
    return await this.request(this.baseUrl, {
      method: "POST",
      body: formData,
    });
  },

  async updateMenu(id, formData) {
    formData.append("_method", "PUT");

    return await this.request(`${this.baseUrl}/${id}`, {
      method: "POST",
      body: formData,
    });
  },

  async deleteMenu(id) {
    return await this.request(`${this.baseUrl}/${id}`, {
      method: "DELETE",
    });
  },
});
